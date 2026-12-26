<!DOCTYPE html>
<html><body style="margin:0;background:#fff9ef;font-family:Arial,sans-serif;color:#28231f">
<table width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:20px">
<table width="560" cellpadding="0" cellspacing="0" style="max-width:100%;background:#fff;border:1px solid #eadfca;border-radius:12px">
<tr><td style="background:#7a1418;color:#fff;padding:16px 20px;border-radius:12px 12px 0 0;font-size:18px">{{ site_name() }}</td></tr>
<tr><td style="padding:20px;line-height:1.6">{!! nl2br(e($body)) !!}
@if($url)<p><a href="{{ $url }}" style="display:inline-block;background:#e8620c;color:#fff;padding:10px 18px;border-radius:999px;text-decoration:none">View details</a></p>@endif</td></tr>
<tr><td style="padding:12px 20px;font-size:12px;color:#777;border-top:1px solid #eee">{{ setting('contact.email') }} {{ setting('contact.phone') }}</td></tr>
</table></td></tr></table></body></html>
