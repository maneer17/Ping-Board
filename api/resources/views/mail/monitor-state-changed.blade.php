<!DOCTYPE html>
<html>
<body>
    <p>Monitor <strong>{{ $monitor->name }}</strong> ({{ $monitor->url }}) changed state.</p>
    <p>{{ $previousState->value }} &rarr; {{ $nextState->value }}</p>
    <p>At: {{ $transitionedAt->copy()->utc()->format('Y-m-d\TH:i:s\Z') }}</p>
</body>
</html>
