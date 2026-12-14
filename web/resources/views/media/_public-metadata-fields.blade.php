@php
    $resource = $resource ?? null;
@endphp

<fieldset class="rounded-2xl border border-ink-100 bg-ink-50/40 p-4">
    <legend class="px-1 text-xs font-semibold uppercase tracking-wide text-ink-500">选填公开信息</legend>
    <p class="mb-3 text-xs text-ink-500">
        用于按署名、活动地点和日期检索。署名留空时显示文件内嵌作者，拍摄日期留空时使用文件拍摄时间；活动地点留空则不显示。上传账号不一定是摄影师。
    </p>

    <div class="grid gap-3 sm:grid-cols-3">
        <x-field name="credit" label="署名" :value="old('credit', $resource?->credit)"
                 :maxlength="60" placeholder="例如：摄影社 李明" hint="填写实际拍摄者。" />

        <x-field name="venue" label="活动地点" :value="old('venue', $resource?->venue)"
                 :maxlength="80" placeholder="例如：东操场" hint="请勿填写私人住址。" />

        <x-field name="shot_date" label="校正拍摄日期" type="date"
                 :value="old('shot_date', $resource?->shot_date?->format('Y-m-d'))"
                 hint="留空则使用文件中的拍摄时间。" />
    </div>
</fieldset>
