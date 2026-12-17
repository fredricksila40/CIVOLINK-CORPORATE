@php
    $subjectLabel = match (true) {
        $subject instanceof \App\Models\ContentRecord => $subject->label,
        $subject instanceof \App\Models\Product => $subject->name,
        $subject instanceof \App\Models\Domain => $subject->domain,
        $subject instanceof \App\Models\Page => $subject->name,
        $subject instanceof \App\Models\Section => $subject->key,
        default => '#'.$subject->id,
    };
    $returnUrl = $returnUrl ?? url()->current();
@endphp

<div class="status-bar">
  <span class="label">Publication state</span>
  <span class="badge badge--{{ $subject->status }}">{{ \App\Support\ContentState::label($subject->status) }}</span>
  <span class="badge badge--{{ $subject->visibility === 'internal' ? 'internal' : 'public' }}">
    {{ $subject->visibility === 'internal' ? 'Internal only' : 'Public visibility' }}
  </span>

  @if (!empty($transitions))
    @foreach ($transitions as $to)
      <form class="inline-form" method="post" action="{{ route('admin.status') }}">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">
        <input type="hidden" name="id" value="{{ $subject->id }}">
        <input type="hidden" name="to" value="{{ $to }}">
        <input type="hidden" name="return" value="{{ $returnUrl }}">
        @if ($to === 'review')
          <button class="btn btn--ghost btn--sm" type="submit">Submit for review</button>
        @elseif ($to === 'approved')
          <button class="btn btn--navy btn--sm" type="submit">Approve</button>
        @elseif ($to === 'published')
          <button class="btn btn--primary btn--sm" type="submit">Publish</button>
        @elseif ($to === 'draft' && $subject->status === 'review')
          <button class="btn btn--ghost btn--sm" type="submit">Withdraw to draft</button>
        @elseif ($to === 'draft')
          <button class="btn btn--ghost btn--sm" type="submit">Return to draft</button>
        @else
          <button class="btn btn--ghost btn--sm" type="submit">{{ \App\Support\ContentState::label($to) }}</button>
        @endif
      </form>
    @endforeach
  @else
    <span class="label">No further transitions available for your role.</span>
  @endif

  @if ($subject instanceof \App\Models\Page && $subject->status === 'published')
    <a class="btn btn--ghost btn--sm" href="{{ route('admin.preview', $subject->slug) }}" target="_blank" rel="noopener">Preview ↗</a>
  @endif
</div>
