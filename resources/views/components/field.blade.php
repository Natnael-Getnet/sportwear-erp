{{-- <x-field name="customer_name" label="Customer Name" :value="$customer->customer_name" required /> --}}
@props(['name', 'label', 'type' => 'text', 'value' => null])
<div>
    <label for="{{ $name }}" class="label">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" {{ $attributes->merge(['class' => 'input']) }}>
    @error($name)<p class="error">{{ $message }}</p>@enderror
</div>
