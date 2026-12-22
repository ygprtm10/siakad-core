<x-filament::input.checkbox
    :aria-label="__('class_batch.select_all')"
    x-on:change="for (const box of $el.closest('table').querySelectorAll('tbody input[type=checkbox]')) {
        if (box.checked !== $el.checked) box.click()
    }"
/>
