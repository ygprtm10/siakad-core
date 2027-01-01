@foreach ($cells as $cell)
    <td class="fi-ta-cell beranda-ta-footer-cell {{ $cell['align_class'] }}">
        {{ $cell['value'] }}
    </td>
@endforeach
