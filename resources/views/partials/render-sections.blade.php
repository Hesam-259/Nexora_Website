@foreach($sections as $section)
    @if($section->is_visible && view()->exists('sections.'.$section->type))
        @include('sections.'.$section->type, ['content' => $section->content ?? [], 'settings' => $section->settings ?? [], 'section' => $section])
    @endif
@endforeach
