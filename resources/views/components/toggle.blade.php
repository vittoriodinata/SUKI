@props(['name','label','checked'=>false])<label class="check-row"><input type="checkbox" name="{{ $name }}" value="1" @checked(old($name,$checked)) {{ $attributes }}>{{ $label }}</label>
