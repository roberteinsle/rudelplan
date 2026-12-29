@props(['type', 'name', 'value', 'text', 'checked' => false])
<label class="choice">
    <input type="{{ $type }}" name="{{ $name }}" value="{{ $value }}" @checked($checked)>
    <span>
        <span class="block">{{ $text['label'] }}</span>
        @isset($text['hint'])
            <span class="block text-sm text-muted">{{ $text['hint'] }}</span>
        @endisset
    </span>
</label>
