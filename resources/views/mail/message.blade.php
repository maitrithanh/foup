{{-- Bố cục bảng và style tại chỗ, vì nhiều ứng dụng mail (nhất là Outlook) bỏ qua CSS hiện đại. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>{{ $subject }}</title>
    <style>
        :root { color-scheme: light dark; }
        @media (max-width: 520px) {
            .pad { padding: 28px 22px !important; }
            .button a { display: block !important; }
        }
        @media (prefers-color-scheme: dark) {
            .page { background: #0b1020 !important; }
            .card { background: #151b2e !important; border-color: #29314a !important; }
            .box { background: #1c243b !important; }
            .strong { color: #f3f5fb !important; }
            .text { color: #c4cbe0 !important; }
            .soft { color: #98a2bf !important; }
            .line { border-color: #29314a !important; }
            .link { color: #8db4ff !important; }
        }
    </style>
</head>
@php($font = "font-family: 'Google Sans', 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;")
<body class="page" style="margin: 0; padding: 0; background: #eef3fd;">
{{-- Dòng xem trước trong hộp thư đến. --}}
<div style="display: none; max-height: 0; overflow: hidden;">{{ $introLines[0] ?? '' }}</div>
<table role="presentation" class="page" width="100%" cellpadding="0" cellspacing="0" style="background: #eef3fd;">
    <tr>
        <td align="center" style="padding: 40px 16px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 520px;">
                <tr>
                    <td style="padding: 0 4px 18px;">
                        <table role="presentation" cellpadding="0" cellspacing="0">
                            <tr>
                                <td><img src="{{ $message->embed(public_path('brand/foup-ribbon-v2-favicon.png')) }}" width="32" height="32" alt="" style="display: block; border: 0;"></td>
                                <td class="strong" style="{{ $font }} padding-left: 10px; font-size: 18px; font-weight: 600; color: #0f1a33;">{{ config('app.name') }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td class="card pad" style="background: #ffffff; border: 1px solid #dbe4f6; border-radius: 16px; padding: 36px 36px 32px;">
                        <h1 class="strong" style="{{ $font }} margin: 0; font-size: 24px; line-height: 32px; font-weight: 600; color: #0f1a33;">{{ $greeting }}</h1>
                        @foreach ($introLines as $line)
                            <p class="text" style="{{ $font }} margin: 12px 0 0; font-size: 16px; line-height: 25px; color: #3d4966;">{{ $line }}</p>
                        @endforeach
                        @if ($details)
                            <table role="presentation" class="box" width="100%" cellpadding="0" cellspacing="0" style="margin-top: 22px; background: #f4f7fe; border-radius: 12px;">
                                @foreach ($details as $name => $value)
                                    <tr>
                                        <td class="soft" width="104" valign="top" style="{{ $font }} padding: {{ $loop->first ? 14 : 5 }}px 0 {{ $loop->last ? 14 : 5 }}px 18px; font-size: 14px; line-height: 21px; color: #5b6785;">{{ $name }}</td>
                                        <td class="strong" valign="top" style="{{ $font }} padding: {{ $loop->first ? 14 : 5 }}px 18px {{ $loop->last ? 14 : 5 }}px 8px; font-size: 14px; line-height: 21px; font-weight: 600; color: #0f1a33; word-break: break-word;">{{ $value }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                        <table role="presentation" class="button" width="100%" cellpadding="0" cellspacing="0" style="margin-top: 26px;">
                            <tr>
                                <td><a href="{{ $actionUrl }}" style="{{ $font }} display: inline-block; background: #1a5ce0; border: 1px solid #1a5ce0; border-radius: 10px; padding: 13px 26px; font-size: 16px; line-height: 20px; font-weight: 600; color: #ffffff; text-align: center; text-decoration: none;">{{ $actionText }}</a></td>
                            </tr>
                        </table>
                        @foreach ($outroLines as $line)
                            <p class="soft" style="{{ $font }} margin: 22px 0 0; font-size: 14px; line-height: 21px; color: #5b6785;">{{ $line }}</p>
                        @endforeach
                        <p class="soft line" style="{{ $font }} margin: 24px 0 0; padding-top: 18px; border-top: 1px solid #e3eaf8; font-size: 13px; line-height: 20px; color: #5b6785;">{{ __('Không bấm được nút? Chép địa chỉ này vào trình duyệt:') }}<br><a class="link" href="{{ $actionUrl }}" style="color: #1a5ce0; text-decoration: none; word-break: break-all;">{{ $actionUrl }}</a></p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
