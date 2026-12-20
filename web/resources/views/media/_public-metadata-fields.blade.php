@php
    $resource = $resource ?? null;
@endphp

<fieldset class="rounded-2xl border border-ink-100 bg-ink-50/40 p-4">
    <legend class="px-1 text-xs font-semibold uppercase tracking-wide text-ink-500">选填公开信息</legend>
    <p class="mb-3 text-xs text-ink-500">
        用于按署名和日期检索。署名留空时显示文件内嵌作者，拍摄日期留空时使用文件拍摄时间。上传账号不一定是摄影师。
    </p>

    <div class="grid gap-3 sm:grid-cols-2">
        <x-field name="credit" label="署名" :value="old('credit', $resource?->credit)"
                 :maxlength="60" placeholder="例如：摄影社 李明" hint="填写实际拍摄者。" />

        <x-field name="shot_date" label="校正拍摄日期" type="date"
                 :value="old('shot_date', $resource?->shot_date?->format('Y-m-d'))"
                 hint="留空则使用文件中的拍摄时间。" />
    </div>
</fieldset>
