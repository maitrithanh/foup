{!! $greeting !!}

@foreach ($introLines as $line)
{!! $line !!}

@endforeach
@foreach ($details as $name => $value)
{!! $name !!}: {!! $value !!}
@endforeach

{!! $actionText !!}: {!! $actionUrl !!}

@foreach ($outroLines as $line)
{!! $line !!}

@endforeach
{!! config('app.name') !!}
