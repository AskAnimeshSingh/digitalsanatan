<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Field;
use App\Admin\Registry;
use App\Admin\Resource;
use App\Admin\SeoFields;
use App\Http\Controllers\Controller;
use App\Services\Exporter;
use App\Services\MediaService;
use App\Support\Activity;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResourceController extends Controller
{
    public function __construct(private MediaService $media) {}

    public function index(Request $request, string $resource)
    {
        $r = $this->resolve($resource, 'view');

        return view('admin.resource.index', [
            'r' => $r,
            'records' => $this->filtered($r, $request)->paginate(20)->withQueryString(),
        ]);
    }

    public function export(Request $request, string $resource, Exporter $exporter)
    {
        $r = $this->resolve($resource, 'view');
        abort_unless($r->exportable, 404);
        Activity::log('export', "Exported {$r->title}");

        $rows = (function () use ($r, $request) {
            foreach ($this->filtered($r, $request)->lazy(500) as $record) {
                yield collect($r->columns)->keys()->map(function ($key) use ($record) {
                    $value = data_get($record, $key);

                    return $value instanceof \DateTimeInterface ? $value->format('Y-m-d H:i') : (is_bool($value) ? ($value ? 'Yes' : 'No') : $value);
                })->all();
            }
        })();

        return $exporter->download($r->key, $request->query('format', 'csv'), array_values($r->columns), $rows);
    }

    public function create(string $resource)
    {
        $r = $this->resolve($resource, 'manage');
        abort_unless($r->canCreate, 404);

        return view('admin.resource.form', ['r' => $r, 'record' => new $r->model, 'fields' => $r->fields()]);
    }

    public function store(Request $request, string $resource)
    {
        $r = $this->resolve($resource, 'manage');
        abort_unless($r->canCreate, 404);
        $record = $this->persist($r, new $r->model, $request);
        Activity::log('created', "{$r->singular} #{$record->getKey()} created", $record);

        return redirect()->route('admin.resource.edit', [$r->key, $record->getKey()])->with('status', "{$r->singular} created.");
    }

    public function edit(string $resource, int $id)
    {
        $r = $this->resolve($resource, 'view');
        $record = $r->query()->findOrFail($id);
        $r->authorizeRecord($record);

        return view('admin.resource.form', ['r' => $r, 'record' => $record, 'fields' => $r->canEdit ? $r->fields($record) : []]);
    }

    public function update(Request $request, string $resource, int $id)
    {
        $r = $this->resolve($resource, 'manage');
        abort_unless($r->canEdit, 404);
        $record = $r->model::findOrFail($id);
        $r->authorizeRecord($record);
        $this->persist($r, $record, $request);
        Activity::log('updated', "{$r->singular} #{$record->getKey()} updated", $record, ['fields' => array_keys($record->getChanges())]);

        return back()->with('status', "{$r->singular} saved.");
    }

    public function destroy(string $resource, int $id)
    {
        $r = $this->resolve($resource, 'manage');
        abort_unless($r->canDelete, 404);
        $record = $r->model::findOrFail($id);
        $r->authorizeRecord($record);
        try {
            $r->deleting($record);
            $record->delete();
        } catch (QueryException) {
            return back()->withErrors(['delete' => 'This record is in use and cannot be deleted. Deactivate it instead.']);
        }
        Activity::log('deleted', "{$r->singular} #{$id} deleted", $record);

        return redirect()->route('admin.resource.index', $r->key)->with('status', "{$r->singular} deleted.");
    }

    private function resolve(string $key, string $ability): Resource
    {
        $r = Registry::make($key);
        abort_unless(auth()->user()->can("{$key}.{$ability}") || ($ability === 'view' && auth()->user()->can("{$key}.manage")), 403);

        return $r;
    }

    private function filtered(Resource $r, Request $request): Builder
    {
        $query = $r->query();
        $term = trim((string) $request->query('q'));
        if ($term !== '' && $r->search) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $query->where(fn ($q) => collect($r->search)->each(fn ($col) => $q->orWhere($col, 'like', $like)));
        }
        foreach ($r->filters() as $column => $options) {
            $value = $request->query($column);
            if ($value !== null && $value !== '' && array_key_exists($value, $options)) {
                $query->where($column, $value);
            }
        }
        foreach (['from' => '>=', 'to' => '<='] as $param => $op) {
            if ($date = strtotime((string) $request->query($param))) {
                $query->whereDate((new $r->model)->getTable().'.created_at', $op, date('Y-m-d', $date));
            }
        }

        return $query->orderBy($r->order[0], $r->order[1]);
    }

    private function persist(Resource $r, Model $record, Request $request): Model
    {
        $fields = $r->fields($record->exists ? $record : null);
        $rules = [];
        foreach ($fields as $f) {
            $rules += $this->rulesFor($f);
        }
        if ($r->seo) {
            foreach (SeoFields::all() as $f) {
                $rules['seo.'.$f->name] = $f->validation();
            }
        }
        $request->validate($rules, [], collect($fields)->mapWithKeys(fn ($f) => [$f->name => $f->label])->all());

        return DB::transaction(function () use ($r, $record, $request, $fields) {
            $data = [];
            $repeaters = [];
            foreach ($fields as $f) {
                if ($f->type === 'repeater') {
                    $repeaters[$f->name] = $f;

                    continue;
                }
                $this->assign($data, $f, $request, $record->exists ? $record->getAttribute($f->name) : null);
            }

            if (collect($fields)->contains(fn ($f) => $f->type === 'slug')) {
                $data['slug'] = $this->slug($record, $data['slug'] ?? null, $data['title'] ?? $data['name'] ?? '');
            }

            $r->saving($data, $record, $request);

            // Repeaters backed by a JSON column are saved with the record, the rest are child rows.
            foreach ($repeaters as $name => $f) {
                if (! method_exists($record, $name)) {
                    $data[$name] = $this->jsonRows($f, $request, (array) $record->getAttribute($name));
                    unset($repeaters[$name]);
                }
            }

            $record->fill($data)->save();

            foreach ($repeaters as $name => $f) {
                $this->syncRows($record, $f, $request);
            }

            if ($r->seo) {
                $seo = array_map(fn ($v) => filled($v) ? $v : null, (array) $request->input('seo', []));
                $allowed = array_map(fn ($f) => $f->name, SeoFields::all());
                $seo = array_intersect_key($seo, array_flip($allowed));
                if (array_filter($seo)) {
                    $record->seo()->updateOrCreate([], $seo);
                } else {
                    $record->seo()->delete();
                }
            }

            $r->saved($record, $request);

            return $record;
        });
    }

    private function rulesFor(Field $f, string $prefix = ''): array
    {
        $key = $prefix.$f->name;

        return match ($f->type) {
            'image' => [$key => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240']],
            'audio' => [$key => ['nullable', 'file', 'mimes:mp3,m4a,ogg,wav', 'max:30720']],
            'video' => [$key => ['nullable', 'file', 'mimes:mp4,webm', 'max:102400']],
            'gallery' => [$key => ['nullable', 'array', 'max:20'], $key.'.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:10240']],
            'checkbox' => [$key => ['nullable', 'boolean']],
            'repeater' => collect($f->fields)->flatMap(fn ($sub) => $this->rulesFor($this->optional($sub), $key.'.*.'))->all() + [$key => ['nullable', 'array', 'max:60']],
            default => [$key => $f->validation()],
        };
    }

    /** A blank repeater row is ignored, so sub fields are validated only when the row has content. */
    private function optional(Field $f): Field
    {
        $copy = clone $f;
        $copy->rules = array_values(array_diff($copy->rules, ['required']));

        return $copy;
    }

    private function assign(array &$data, Field $f, Request $request, mixed $current): void
    {
        $name = $f->name;
        switch ($f->type) {
            case 'image':
            case 'audio':
            case 'video':
                if ($request->hasFile($name)) {
                    $data[$name] = $f->type === 'image' ? $this->media->image($request->file($name), 'uploads') : $this->media->file($request->file($name), $f->type);
                    $this->media->delete($current);
                } elseif ($request->boolean('remove_'.$name)) {
                    $this->media->delete($current);
                    $data[$name] = null;
                }
                break;
            case 'gallery':
                $remove = (array) $request->input('remove_'.$name, []);
                $keep = array_values(array_diff((array) $current, $remove));
                array_map($this->media->delete(...), array_intersect((array) $current, $remove));
                foreach ((array) $request->file($name, []) as $file) {
                    $keep[] = $this->media->image($file, 'gallery');
                }
                $data[$name] = $keep ?: null;
                break;
            case 'checkbox':
                $data[$name] = $request->boolean($name);
                break;
            case 'richtext':
                $data[$name] = Html::clean($request->input($name));
                break;
            case 'lines':
                $data[$name] = array_values(array_filter(array_map('trim', explode("\n", (string) $request->input($name)))));
                break;
            default:
                $data[$name] = $request->input($name);
        }
    }

    private function rowHasContent(Field $f, array $row, Request $request, string $path): bool
    {
        foreach ($f->fields as $sub) {
            if ($sub->type !== 'checkbox' && ($sub->default === null || $sub->type === 'select')
                && (filled($row[$sub->name] ?? null) || $request->hasFile("{$path}.{$sub->name}"))) {
                return true;
            }
        }

        return false;
    }

    private function jsonRows(Field $f, Request $request, array $current): ?array
    {
        $rows = [];
        foreach ((array) $request->input($f->name, []) as $i => $row) {
            $path = "{$f->name}.{$i}";
            if (! empty($row['_delete']) || ! $this->rowHasContent($f, $row, $request, $path)) {
                continue;
            }
            $item = [];
            foreach ($f->fields as $sub) {
                if ($sub->type === 'image') {
                    $item[$sub->name] = $request->hasFile("{$path}.{$sub->name}")
                        ? $this->media->image($request->file("{$path}.{$sub->name}"), 'uploads')
                        : ($current[$row['_index'] ?? -1][$sub->name] ?? null);
                } else {
                    $item[$sub->name] = $row[$sub->name] ?? null;
                }
            }
            $rows[] = $item;
        }

        return $rows ?: null;
    }

    private function syncRows(Model $record, Field $f, Request $request): void
    {
        $relation = $f->name;
        foreach ((array) $request->input($f->name, []) as $i => $row) {
            $existing = ! empty($row['id']) ? $record->{$relation}()->whereKey($row['id'])->first() : null;
            if (! empty($row['_delete'])) {
                $existing?->delete();

                continue;
            }
            if (! $existing && ! $this->rowHasContent($f, $row, $request, "{$f->name}.{$i}")) {
                continue;
            }
            foreach ($f->fields as $sub) {
                if ($sub->isRequired() && blank($row[$sub->name] ?? null)) {
                    throw ValidationException::withMessages(["{$f->name}.{$i}.{$sub->name}" => "{$f->label}: {$sub->label} is required."]);
                }
            }
            $values = [];
            foreach ($f->fields as $sub) {
                $value = $row[$sub->name] ?? null;
                $values[$sub->name] = $sub->type === 'checkbox' ? (bool) $value : (filled($value) ? $value : $sub->default);
            }
            $existing ? $existing->update($values) : $record->{$relation}()->create($values);
        }
    }

    private function slug(Model $record, ?string $slug, string $title): string
    {
        $base = Str::slug($slug ?: $title) ?: ($record->slug ?: Str::lower(Str::random(8)));
        $candidate = $base;
        $i = 2;
        $query = fn () => method_exists($record, 'bootSoftDeletes') ? $record->newQuery()->withTrashed() : $record->newQuery();
        while ($query()->where('slug', $candidate)->when($record->exists, fn ($q) => $q->whereKeyNot($record->getKey()))->exists()) {
            $candidate = $base.'-'.$i++;
        }

        return $candidate;
    }
}
