<div class="member-field-grid">
    <x-field name="credit" label="署名（可选）" :value="old('credit', $resource?->credit)"
             :maxlength="60" hint="留空时显示文件中的作者。" />
    <x-field name="shot_date" label="校正拍摄日期（可选）" type="date"
             :value="old('shot_date', $resource?->shot_date?->format('Y-m-d'))"
             hint="留空时使用文件中的拍摄时间。" />
</div>
