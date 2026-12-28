<div class="mb-3">
  <label class="form-label required" for="{{ $name }}">{{ $label }}</label>
  <input type="{{ $type ?? 'text' }}" class="form-control @error($name) is-invalid @enderror" name="{{ $name }}" id="{{ $name }}"
    value="{{ ($type ?? '') === 'password' ? '' : old($name, $value ?? '') }}" autocomplete="{{ $autocomplete ?? 'off' }}" required @disabled($disabled ?? false)>
  @error($name)
    <div class="invalid-feedback">{{ $message }}</div>
  @enderror
</div>
