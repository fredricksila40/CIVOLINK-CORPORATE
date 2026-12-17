@extends('admin.layout')

@section('title', 'Section: '.$section->key)
@section('heading', 'Section: '.($section->title ?: $section->key))
@section('crumbs')
  <a href="{{ route('admin.pages.index') }}">Pages</a> /
  <a href="{{ route('admin.pages.edit', $page) }}">{{ $page->name }}</a> /
  {{ $section->key }}
@endsection

@section('content')
  @include('admin.partials.status-bar', ['subject' => $section, 'type' => 'section', 'returnUrl' => url()->current()])

  @php
      $data = old('data', $section->data) ?? [];
      $bodyTypes = ['hero', 'prose', 'notice', 'cta', 'cards', 'list', 'domains', 'mission', 'contact_channels'];
      $hasBodyField = in_array($section->type, $bodyTypes, true);
  @endphp

  <div class="panel">
    <h2>{{ $section->typeLabel() }}</h2>
    <p class="sub">
      On page <strong>{{ $page->name }}</strong> · position {{ $section->sort_order }} ·
      key <code>{{ $section->key }}</code>
      @if (in_array($section->type, ['registration', 'contact_channels', 'products', 'domains'], true))
        <br>This section renders from central records — edit those under Records / Products / Destinations.
      @endif
    </p>

    <form method="post" action="{{ route('admin.sections.update', $section) }}">
      @csrf
      @method('PUT')

      <div class="form-grid">
        {{-- Shared fields --}}
        <div class="field">
          <label for="title">Heading</label>
          <input id="title" type="text" name="title" value="{{ old('title', $section->title) }}" maxlength="200">
          @error('title')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="sort_order">Position on page</label>
          <input id="sort_order" type="number" name="sort_order" value="{{ old('sort_order', $section->sort_order) }}" min="0" max="9999" required>
          @error('sort_order')<div class="error">{{ $message }}</div>@enderror
        </div>

        @if ($hasBodyField)
          <div class="field full">
            <label for="body">{{ $section->type === 'prose' ? 'Body text (separate paragraphs with a blank line)' : 'Body / intro text' }}</label>
            <textarea id="body" name="body" rows="6">{{ old('body', $section->body) }}</textarea>
            @error('body')<div class="error">{{ $message }}</div>@enderror
          </div>
        @endif

        {{-- Type-specific structured fields --}}

        @if ($section->type === 'hero')
          <div class="field">
            <label for="d_theme">Banner style</label>
            <select id="d_theme" name="data[theme]">
              <option value="dark" @selected(($data['theme'] ?? 'dark') === 'dark')>Dark (navy)</option>
              <option value="light" @selected(($data['theme'] ?? '') === 'light')>Light</option>
            </select>
          </div>
          <div class="field">
            <label for="d_eyebrow">Eyebrow (small label above heading)</label>
            <input id="d_eyebrow" type="text" name="data[eyebrow]" value="{{ $data['eyebrow'] ?? '' }}" maxlength="80">
          </div>
          <div class="field">
            <label for="d_tagline">Tagline line (optional)</label>
            <input id="d_tagline" type="text" name="data[tagline]" value="{{ $data['tagline'] ?? '' }}" maxlength="120">
          </div>
          <div class="field">
            <label>Layout</label>
            <div class="checkbox-row">
              <input id="d_single" type="checkbox" name="data[single]" value="1" @checked(!empty($data['single']))>
              <label for="d_single">Single-column (no right panel)</label>
            </div>
          </div>
          <div class="field">
            <label>Decorative network motif</label>
            <div class="checkbox-row">
              <input id="d_motif" type="checkbox" name="data[motif]" value="1" @checked(!empty($data['motif']))>
              <label for="d_motif">Show SVG motif on the right</label>
            </div>
          </div>

          @php $panel = $data['panel'] ?? null; @endphp
          <div class="field full">
            <label>Right-side panel (optional — ignored when the motif is on)</label>
            <div class="form-grid">
              <div class="field">
                <label for="d_panel_heading">Panel heading</label>
                <input id="d_panel_heading" type="text" name="data[panel][heading]" value="{{ $panel['heading'] ?? '' }}" maxlength="80">
              </div>
              <div class="field">
                <label>Panel style</label>
                <div class="checkbox-row">
                  <input id="d_panel_light" type="checkbox" name="data[panel][light]" value="1" @checked(!empty($panel['light']))>
                  <label for="d_panel_light">Light panel (light heroes)</label>
                </div>
              </div>
              <div class="field full">
                <label for="d_panel_text">Panel paragraph (when there are no panel items)</label>
                <input id="d_panel_text" type="text" name="data[panel][text]" value="{{ $panel['text'] ?? '' }}" maxlength="300">
              </div>
              <div class="field full">
                <label>Panel items</label>
                <div data-repeat-list="panel_items">
                  @foreach (($panel['items'] ?? []) as $i => $item)
                    <div class="repeat-item">
                      <button type="button" class="remove-row">Remove</button>
                      <div class="repeat-head">Item {{ $i + 1 }}</div>
                      <div class="form-grid">
                        <div class="field"><label>Lead text (bold)</label><input type="text" name="data[panel][items][{{ $i }}][strong]" value="{{ $item['strong'] ?? '' }}"></div>
                        <div class="field"><label>Trailing text</label><input type="text" name="data[panel][items][{{ $i }}][text]" value="{{ $item['text'] ?? '' }}"></div>
                        <div class="field"><label>Badge (optional)</label><input type="text" name="data[panel][items][{{ $i }}][badge]" value="{{ $item['badge'] ?? '' }}"></div>
                        <div class="field"><label>Badge style</label>
                          <select name="data[panel][items][{{ $i }}][badge_class]">
                            <option value="dev" @selected(($item['badge_class'] ?? 'dev') === 'dev')>In development</option>
                            <option value="planned" @selected(($item['badge_class'] ?? '') === 'planned')>Planned</option>
                            <option value="future" @selected(($item['badge_class'] ?? '') === 'future')>Future concept</option>
                            <option value="prep" @selected(($item['badge_class'] ?? '') === 'prep')>In preparation</option>
                          </select>
                        </div>
                      </div>
                    </div>
                  @endforeach
                </div>
                <template data-repeat-template="panel_items">
                  <div class="repeat-item">
                    <button type="button" class="remove-row">Remove</button>
                    <div class="repeat-head">New item</div>
                    <div class="form-grid">
                      <div class="field"><label>Lead text (bold)</label><input type="text" name="data[panel][items][{i}][strong]"></div>
                      <div class="field"><label>Trailing text</label><input type="text" name="data[panel][items][{i}][text]"></div>
                      <div class="field"><label>Badge (optional)</label><input type="text" name="data[panel][items][{i}][badge]"></div>
                      <div class="field"><label>Badge style</label>
                        <select name="data[panel][items][{i}][badge_class]">
                          <option value="dev">In development</option>
                          <option value="planned">Planned</option>
                          <option value="future">Future concept</option>
                          <option value="prep">In preparation</option>
                        </select>
                      </div>
                    </div>
                  </div>
                </template>
                <button type="button" class="btn btn--ghost btn--sm" data-repeat-add="panel_items">+ Add panel item</button>
              </div>
            </div>
          </div>
        @endif

        @if ($section->type === 'prose')
          <div class="field">
            <label for="d_band">Band</label>
            <select id="d_band" name="data[band]">
              <option value="plain" @selected(($data['band'] ?? 'plain') === 'plain')>Plain</option>
              <option value="cloud" @selected(($data['band'] ?? '') === 'cloud')>Cloud</option>
              <option value="navy" @selected(($data['band'] ?? '') === 'navy')>Navy</option>
            </select>
          </div>
          <div class="field">
            <label for="d_eyebrow">Eyebrow (optional)</label>
            <input id="d_eyebrow" type="text" name="data[eyebrow]" value="{{ $data['eyebrow'] ?? '' }}" maxlength="80">
          </div>
          <div class="field">
            <label>Layout</label>
            <div class="checkbox-row">
              <input id="d_centered" type="checkbox" name="data[centered]" value="1" @checked(!empty($data['centered']))>
              <label for="d_centered">Centre the text (tagline band)</label>
            </div>
          </div>
          <div class="field">
            <label for="d_button_href">Button target (optional)</label>
            <input id="d_button_href" type="text" name="data[button_href]" value="{{ $data['button_href'] ?? '' }}" placeholder="/services">
          </div>
          <div class="field">
            <label for="d_button_label">Button label</label>
            <input id="d_button_label" type="text" name="data[button_label]" value="{{ $data['button_label'] ?? '' }}" placeholder="View services">
          </div>
          <div class="field">
            <label for="d_button2_href">Second button target (optional)</label>
            <input id="d_button2_href" type="text" name="data[button2_href]" value="{{ $data['button2_href'] ?? '' }}" placeholder="/platforms">
          </div>
          <div class="field">
            <label for="d_button2_label">Second button label</label>
            <input id="d_button2_label" type="text" name="data[button2_label]" value="{{ $data['button2_label'] ?? '' }}" placeholder="See platforms">
          </div>
          @php $figure = $data['figure'] ?? null; @endphp
          <div class="field full">
            <label>Illustration (optional — right column)</label>
            <div class="form-grid">
              <div class="field"><label for="d_fig_src">Image path (under public/)</label><input id="d_fig_src" type="text" name="data[figure][src]" value="{{ $figure['src'] ?? '' }}" placeholder="assets/logos/CIVOLINK_Primary.png"></div>
              <div class="field"><label for="d_fig_alt">Alt text</label><input id="d_fig_alt" type="text" name="data[figure][alt]" value="{{ $figure['alt'] ?? '' }}"></div>
              <div class="field full"><label for="d_fig_caption">Caption</label><input id="d_fig_caption" type="text" name="data[figure][caption]" value="{{ $figure['caption'] ?? '' }}"></div>
            </div>
          </div>
          @php $note = $data['split_note'] ?? null; @endphp
          <div class="field full">
            <label>Side note (optional — right column when no illustration)</label>
            <div class="form-grid">
              <div class="field"><label for="d_sn_lead">Bold lead-in</label><input id="d_sn_lead" type="text" name="data[split_note][lead]" value="{{ $note['lead'] ?? '' }}" placeholder="No public API is claimed."></div>
              <div class="field full"><label for="d_sn_text">Text</label><textarea id="d_sn_text" name="data[split_note][text]" rows="3">{{ $note['text'] ?? '' }}</textarea></div>
            </div>
          </div>
          @php $notice = $data['notice'] ?? null; @endphp
          <div class="field full">
            <label>Embedded notice (optional)</label>
            <div class="form-grid">
              <div class="field"><label for="d_n_title">Notice title</label><input id="d_n_title" type="text" name="data[notice][title]" value="{{ $notice['title'] ?? '' }}" placeholder="Distinction"></div>
              <div class="field"><label for="d_n_tone">Tone</label>
                <select name="data[notice][tone]">
                  <option value="info" @selected(($notice['tone'] ?? 'info') === 'info')>Informational</option>
                  <option value="draft" @selected(($notice['tone'] ?? '') === 'draft')>Draft / pending</option>
                </select>
              </div>
              <div class="field full"><label for="d_n_body">Notice text</label><textarea id="d_n_body" name="data[notice][body]" rows="3">{{ $notice['body'] ?? '' }}</textarea></div>
            </div>
          </div>
        @endif

        @if ($section->type === 'cards')
          <div class="field">
            <label for="d_eyebrow">Eyebrow (optional)</label>
            <input id="d_eyebrow" type="text" name="data[eyebrow]" value="{{ $data['eyebrow'] ?? '' }}" maxlength="80">
          </div>
          <div class="field">
            <label for="d_columns">Columns</label>
            <select id="d_columns" name="data[columns]">
              <option value="2" @selected((int) ($data['columns'] ?? 3) === 2)>2</option>
              <option value="3" @selected((int) ($data['columns'] ?? 3) === 3)>3</option>
              <option value="4" @selected((int) ($data['columns'] ?? 3) === 4)>4</option>
            </select>
          </div>
          <div class="field">
            <label>Band</label>
            <div class="checkbox-row">
              <input id="d_cloud" type="checkbox" name="data[cloud]" value="1" @checked(!empty($data['cloud']))>
              <label for="d_cloud">Cloud background</label>
            </div>
          </div>
          <div class="field">
            <label for="d_button_href">Head button target (optional)</label>
            <input id="d_button_href" type="text" name="data[button_href]" value="{{ $data['button_href'] ?? '' }}" placeholder="/platforms">
          </div>
          <div class="field">
            <label for="d_button_label">Head button label</label>
            <input id="d_button_label" type="text" name="data[button_label]" value="{{ $data['button_label'] ?? '' }}" placeholder="Full platform directory">
          </div>
          <div class="field full">
            <label>Cards</label>
            <div data-repeat-list="items">
              @foreach (($data['items'] ?? []) as $i => $item)
                <div class="repeat-item">
                  <button type="button" class="remove-row">Remove</button>
                  <div class="repeat-head">Card {{ $i + 1 }}</div>
                  <div class="form-grid">
                    <div class="field"><label>Title</label><input type="text" name="data[items][{{ $i }}][title]" value="{{ $item['title'] ?? '' }}"></div>
                    <div class="field"><label>Icon</label>
                      <select name="data[items][{{ $i }}][icon]">
                        <option value="" @selected(($item['icon'] ?? '') === '')>None</option>
                        <option value="wifi" @selected(($item['icon'] ?? '') === 'wifi')>Wi-Fi arcs</option>
                        <option value="laptop" @selected(($item['icon'] ?? '') === 'laptop')>Laptop</option>
                      </select>
                    </div>
                    <div class="field full"><label>Body</label><textarea rows="3" name="data[items][{{ $i }}][body]">{{ $item['body'] ?? '' }}</textarea></div>
                    <div class="field"><label>Badge (optional)</label><input type="text" name="data[items][{{ $i }}][badge]" value="{{ $item['badge'] ?? '' }}" placeholder="In development"></div>
                    <div class="field"><label>Badge style</label>
                      <select name="data[items][{{ $i }}][badge_class]">
                        <option value="dev" @selected(($item['badge_class'] ?? 'dev') === 'dev')>In development</option>
                        <option value="planned" @selected(($item['badge_class'] ?? '') === 'planned')>Planned</option>
                        <option value="future" @selected(($item['badge_class'] ?? '') === 'future')>Future concept</option>
                        <option value="prep" @selected(($item['badge_class'] ?? '') === 'prep')>In preparation</option>
                        <option value="live" @selected(($item['badge_class'] ?? '') === 'live')>Live</option>
                      </select>
                    </div>
                    <div class="field"><label>Badge position</label>
                      <select name="data[items][{{ $i }}][badge_position]">
                        <option value="before" @selected(($item['badge_position'] ?? 'before') === 'before')>Above heading</option>
                        <option value="after" @selected(($item['badge_position'] ?? '') === 'after')>Below body</option>
                      </select>
                    </div>
                    <div class="field"><label>Flat card (no border/shadow)</label>
                      <select name="data[items][{{ $i }}][flat]">
                        <option value="" @selected(empty($item['flat']))>No</option>
                        <option value="1" @selected(!empty($item['flat']))>Yes</option>
                      </select>
                    </div>
                    <div class="field"><label>Meta label (optional)</label><input type="text" name="data[items][{{ $i }}][meta_label]" value="{{ $item['meta_label'] ?? '' }}" placeholder="Channel"></div>
                    <div class="field"><label>Meta value (optional)</label><input type="text" name="data[items][{{ $i }}][meta]" value="{{ $item['meta'] ?? '' }}" placeholder="info@civolink.co.ke"></div>
                    <div class="field"><label>Link (optional)</label><input type="text" name="data[items][{{ $i }}][href]" value="{{ $item['href'] ?? '' }}" placeholder="/services"></div>
                    <div class="field"><label>Link label</label><input type="text" name="data[items][{{ $i }}][label]" value="{{ $item['label'] ?? '' }}" placeholder="Learn more"></div>
                    <div class="field full"><label>Fallback note (used when there is no link)</label><input type="text" name="data[items][{{ $i }}][note]" value="{{ $item['note'] ?? '' }}"></div>
                  </div>
                </div>
              @endforeach
            </div>
            <template data-repeat-template="items">
              <div class="repeat-item">
                <button type="button" class="remove-row">Remove</button>
                <div class="repeat-head">New card</div>
                <div class="form-grid">
                  <div class="field"><label>Title</label><input type="text" name="data[items][{i}][title]"></div>
                  <div class="field"><label>Icon</label>
                    <select name="data[items][{i}][icon]">
                      <option value="">None</option>
                      <option value="wifi">Wi-Fi arcs</option>
                      <option value="laptop">Laptop</option>
                    </select>
                  </div>
                  <div class="field full"><label>Body</label><textarea rows="3" name="data[items][{i}][body]"></textarea></div>
                  <div class="field"><label>Badge (optional)</label><input type="text" name="data[items][{i}][badge]"></div>
                  <div class="field"><label>Badge style</label>
                    <select name="data[items][{i}][badge_class]">
                      <option value="dev">In development</option>
                      <option value="planned">Planned</option>
                      <option value="future">Future concept</option>
                      <option value="prep">In preparation</option>
                      <option value="live">Live</option>
                    </select>
                  </div>
                  <div class="field"><label>Badge position</label>
                    <select name="data[items][{i}][badge_position]">
                      <option value="before">Above heading</option>
                      <option value="after">Below body</option>
                    </select>
                  </div>
                  <div class="field"><label>Flat card (no border/shadow)</label>
                    <select name="data[items][{i}][flat]">
                      <option value="">No</option>
                      <option value="1">Yes</option>
                    </select>
                  </div>
                  <div class="field"><label>Meta label (optional)</label><input type="text" name="data[items][{i}][meta_label]"></div>
                  <div class="field"><label>Meta value (optional)</label><input type="text" name="data[items][{i}][meta]"></div>
                  <div class="field"><label>Link (optional)</label><input type="text" name="data[items][{i}][href]"></div>
                  <div class="field"><label>Link label</label><input type="text" name="data[items][{i}][label]"></div>
                  <div class="field full"><label>Fallback note (used when there is no link)</label><input type="text" name="data[items][{i}][note]"></div>
                </div>
              </div>
            </template>
            <button type="button" class="btn btn--ghost btn--sm" data-repeat-add="items">+ Add card</button>
          </div>
        @endif

        @if ($section->type === 'list')
          <div class="field">
            <label for="d_eyebrow">Eyebrow (optional)</label>
            <input id="d_eyebrow" type="text" name="data[eyebrow]" value="{{ $data['eyebrow'] ?? '' }}" maxlength="80">
          </div>
          <div class="field">
            <label for="d_style">List style</label>
            <select id="d_style" name="data[style]">
              <option value="checks" @selected(($data['style'] ?? 'checks') === 'checks')>Check marks</option>
              <option value="ordered" @selected(($data['style'] ?? '') === 'ordered')>Numbered</option>
              <option value="plain" @selected(($data['style'] ?? '') === 'plain')>Plain list</option>
              <option value="principles" @selected(($data['style'] ?? '') === 'principles')>Principles (numbered, full width)</option>
              <option value="values" @selected(($data['style'] ?? '') === 'values')>Values (two-column, full width)</option>
            </select>
          </div>
          <div class="field">
            <label for="d_band">Band</label>
            <select id="d_band" name="data[band]">
              <option value="" @selected(($data['band'] ?? '') === '')>Plain</option>
              <option value="section--cloud" @selected(($data['band'] ?? '') === 'section--cloud')>Cloud</option>
              <option value="section--navy" @selected(($data['band'] ?? '') === 'section--navy')>Navy</option>
            </select>
          </div>
          <div class="field">
            <label>Layout</label>
            <div class="checkbox-row">
              <input id="d_full" type="checkbox" name="data[full]" value="1" @checked(!empty($data['full']))>
              <label for="d_full">Full width (no right column)</label>
            </div>
          </div>
          <div class="field">
            <label for="d_intro">Right-column lead-in (optional)</label>
            <input id="d_intro" type="text" name="data[intro]" value="{{ $data['intro'] ?? '' }}" placeholder="What joining the brand means:">
          </div>
          <div class="field">
            <label for="d_button_href">Button target (optional)</label>
            <input id="d_button_href" type="text" name="data[button_href]" value="{{ $data['button_href'] ?? '' }}" placeholder="/technology">
          </div>
          <div class="field">
            <label for="d_button_label">Button label</label>
            <input id="d_button_label" type="text" name="data[button_label]" value="{{ $data['button_label'] ?? '' }}" placeholder="How we build">
          </div>
          <div class="field full">
            <label>Items</label>
            <div data-repeat-list="items">
              @foreach (($data['items'] ?? []) as $i => $item)
                <div class="repeat-item">
                  <button type="button" class="remove-row">Remove</button>
                  <div class="repeat-head">Item {{ $i + 1 }}</div>
                  <div class="form-grid">
                    <div class="field"><label>Term / heading</label><input type="text" name="data[items][{{ $i }}][term]" value="{{ $item['term'] ?? '' }}"></div>
                    <div class="field full"><label>Detail / body</label><textarea rows="2" name="data[items][{{ $i }}][detail]">{{ $item['detail'] ?? '' }}</textarea></div>
                  </div>
                </div>
              @endforeach
            </div>
            <template data-repeat-template="items">
              <div class="repeat-item">
                <button type="button" class="remove-row">Remove</button>
                <div class="repeat-head">New item</div>
                <div class="form-grid">
                  <div class="field"><label>Term / heading</label><input type="text" name="data[items][{i}][term]"></div>
                  <div class="field full"><label>Detail / body</label><textarea rows="2" name="data[items][{i}][detail]"></textarea></div>
                </div>
              </div>
            </template>
            <button type="button" class="btn btn--ghost btn--sm" data-repeat-add="items">+ Add item</button>
          </div>
        @endif

        @if ($section->type === 'notice')
          <div class="field">
            <label for="d_tone">Tone</label>
            <select id="d_tone" name="data[tone]">
              <option value="info" @selected(($data['tone'] ?? 'info') === 'info')>Informational</option>
              <option value="draft" @selected(($data['tone'] ?? '') === 'draft')>Draft / pending</option>
              <option value="restrict" @selected(($data['tone'] ?? '') === 'restrict')>Restriction (grey)</option>
            </select>
          </div>
        @endif

        @if ($section->type === 'cta')
          <div class="field full">
            <label>Buttons</label>
            <div data-repeat-list="actions">
              @foreach (($data['actions'] ?? []) as $i => $action)
                <div class="repeat-item">
                  <button type="button" class="remove-row">Remove</button>
                  <div class="repeat-head">Button {{ $i + 1 }}</div>
                  <div class="form-grid">
                    <div class="field"><label>Link target</label><input type="text" name="data[actions][{{ $i }}][href]" value="{{ $action['href'] ?? '/contact' }}"></div>
                    <div class="field"><label>Label</label><input type="text" name="data[actions][{{ $i }}][label]" value="{{ $action['label'] ?? '' }}"></div>
                    <div class="field"><label>Style</label>
                      <select name="data[actions][{{ $i }}][variant]">
                        <option value="accent" @selected(($action['variant'] ?? 'accent') === 'accent')>Accent (primary action)</option>
                        <option value="ghost" @selected(($action['variant'] ?? '') === 'ghost')>Ghost light (secondary)</option>
                        <option value="primary" @selected(($action['variant'] ?? '') === 'primary')>Navy (light bands)</option>
                      </select>
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
            <template data-repeat-template="actions">
              <div class="repeat-item">
                <button type="button" class="remove-row">Remove</button>
                <div class="repeat-head">New button</div>
                <div class="form-grid">
                  <div class="field"><label>Link target</label><input type="text" name="data[actions][{i}][href]" value="/contact"></div>
                  <div class="field"><label>Label</label><input type="text" name="data[actions][{i}][label]"></div>
                  <div class="field"><label>Style</label>
                    <select name="data[actions][{i}][variant]">
                      <option value="accent">Accent (primary action)</option>
                      <option value="ghost">Ghost light (secondary)</option>
                      <option value="primary">Navy (light bands)</option>
                    </select>
                  </div>
                </div>
              </div>
            </template>
            <button type="button" class="btn btn--ghost btn--sm" data-repeat-add="actions">+ Add button</button>
          </div>
        @endif

        @if ($section->type === 'mission')
          <div class="field">
            <label for="d_eyebrow">Eyebrow (optional)</label>
            <input id="d_eyebrow" type="text" name="data[eyebrow]" value="{{ $data['eyebrow'] ?? '' }}" maxlength="80">
          </div>
          <div class="field">
            <label>Band</label>
            <div class="checkbox-row">
              <input id="d_cloud" type="checkbox" name="data[cloud]" value="1" @checked(!empty($data['cloud']))>
              <label for="d_cloud">Cloud background</label>
            </div>
          </div>
          <div class="field full">
            <label for="d_mission">Mission</label>
            <textarea id="d_mission" name="data[mission]" rows="3">{{ $data['mission'] ?? '' }}</textarea>
          </div>
          <div class="field full">
            <label for="d_vision">Vision</label>
            <textarea id="d_vision" name="data[vision]" rows="3">{{ $data['vision'] ?? '' }}</textarea>
          </div>
        @endif

        @if ($section->type === 'products')
          <div class="field">
            <label for="d_variant">Layout</label>
            <select id="d_variant" name="data[variant]">
              <option value="cards" @selected(($data['variant'] ?? 'cards') === 'cards')>Card grid</option>
              <option value="inventory" @selected(($data['variant'] ?? '') === 'inventory')>Inventory table</option>
              <option value="summary" @selected(($data['variant'] ?? '') === 'summary')>Status summary table</option>
              <option value="details" @selected(($data['variant'] ?? '') === 'details')>Detail blocks (from product records)</option>
            </select>
          </div>
          <div class="field">
            <label for="d_eyebrow">Eyebrow (optional)</label>
            <input id="d_eyebrow" type="text" name="data[eyebrow]" value="{{ $data['eyebrow'] ?? '' }}" maxlength="80">
          </div>
          <div class="field">
            <label>Band</label>
            <div class="checkbox-row">
              <input id="d_cloud" type="checkbox" name="data[cloud]" value="1" @checked(!empty($data['cloud']))>
              <label for="d_cloud">Cloud background</label>
            </div>
          </div>
          @if (($data['variant'] ?? '') === 'inventory')
            <div class="field full">
              <label>Stage key entries</label>
              <div data-repeat-list="stage_key">
                @foreach (($data['stage_key'] ?? []) as $i => $entry)
                  <div class="repeat-item">
                    <button type="button" class="remove-row">Remove</button>
                    <div class="repeat-head">Key entry {{ $i + 1 }}</div>
                    <div class="form-grid">
                      <div class="field"><label>Badge text</label><input type="text" name="data[stage_key][{{ $i }}][badge]" value="{{ $entry['badge'] ?? '' }}"></div>
                      <div class="field"><label>Badge style</label>
                        <select name="data[stage_key][{{ $i }}][badge_class]">
                          <option value="prep" @selected(($entry['badge_class'] ?? '') === 'prep')>In preparation</option>
                          <option value="dev" @selected(($entry['badge_class'] ?? '') === 'dev')>In development</option>
                          <option value="planned" @selected(($entry['badge_class'] ?? '') === 'planned')>Planned</option>
                          <option value="future" @selected(($entry['badge_class'] ?? '') === 'future')>Future concept</option>
                          <option value="live" @selected(($entry['badge_class'] ?? '') === 'live')>Live</option>
                        </select>
                      </div>
                      <div class="field full"><label>Explanation</label><input type="text" name="data[stage_key][{{ $i }}][text]" value="{{ $entry['text'] ?? '' }}"></div>
                    </div>
                  </div>
                @endforeach
              </div>
              <template data-repeat-template="stage_key">
                <div class="repeat-item">
                  <button type="button" class="remove-row">Remove</button>
                  <div class="repeat-head">New key entry</div>
                  <div class="form-grid">
                    <div class="field"><label>Badge text</label><input type="text" name="data[stage_key][{i}][badge]"></div>
                    <div class="field"><label>Badge style</label>
                      <select name="data[stage_key][{i}][badge_class]">
                        <option value="prep">In preparation</option>
                        <option value="dev">In development</option>
                        <option value="planned">Planned</option>
                        <option value="future">Future concept</option>
                        <option value="live">Live</option>
                      </select>
                    </div>
                    <div class="field full"><label>Explanation</label><input type="text" name="data[stage_key][{i}][text]"></div>
                  </div>
                </div>
              </template>
              <button type="button" class="btn btn--ghost btn--sm" data-repeat-add="stage_key">+ Add key entry</button>
            </div>
          @endif
        @endif

        @if ($section->type === 'contact_form')
          <div class="field">
            <label for="d_eyebrow">Eyebrow (optional)</label>
            <input id="d_eyebrow" type="text" name="data[eyebrow]" value="{{ $data['eyebrow'] ?? '' }}" maxlength="80">
          </div>
          <div class="field full">
            <label for="d_notice">Prototype notice above the form</label>
            <textarea id="d_notice" name="data[notice]" rows="3">{{ $data['notice'] ?? '' }}</textarea>
          </div>
          <div class="field full">
            <label for="d_privacy">Privacy line under the fields</label>
            <textarea id="d_privacy" name="data[privacy_line]" rows="2">{{ $data['privacy_line'] ?? '' }}</textarea>
          </div>
          <div class="field">
            <label for="d_aside_title">Right-column notice title</label>
            <input id="d_aside_title" type="text" name="data[aside_title]" value="{{ $data['aside_title'] ?? '' }}" maxlength="80">
          </div>
          <div class="field">
            <label for="d_aside2_title">Right-column draft notice title</label>
            <input id="d_aside2_title" type="text" name="data[aside2_title]" value="{{ $data['aside2_title'] ?? '' }}" maxlength="80">
          </div>
          <div class="field full">
            <label for="d_aside_body">Right-column notice text</label>
            <textarea id="d_aside_body" name="data[aside_body]" rows="3">{{ $data['aside_body'] ?? '' }}</textarea>
          </div>
          <div class="field full">
            <label for="d_aside2_body">Right-column draft notice text</label>
            <textarea id="d_aside2_body" name="data[aside2_body]" rows="3">{{ $data['aside2_body'] ?? '' }}</textarea>
          </div>
        @endif

        @if ($section->type === 'domains')
          <div class="field">
            <label for="d_eyebrow">Eyebrow (optional)</label>
            <input id="d_eyebrow" type="text" name="data[eyebrow]" value="{{ $data['eyebrow'] ?? '' }}" maxlength="80">
          </div>
          <div class="field">
            <label>Band</label>
            <div class="checkbox-row">
              <input id="d_cloud" type="checkbox" name="data[cloud]" value="1" @checked(!empty($data['cloud']))>
              <label for="d_cloud">Cloud background</label>
            </div>
          </div>
        @endif

        @if ($section->type === 'contact_channels')
          <div class="field">
            <label for="d_eyebrow">Eyebrow (optional)</label>
            <input id="d_eyebrow" type="text" name="data[eyebrow]" value="{{ $data['eyebrow'] ?? '' }}" maxlength="80">
          </div>
          <div class="field">
            <label>Band</label>
            <div class="checkbox-row">
              <input id="d_cloud" type="checkbox" name="data[cloud]" value="1" @checked(!empty($data['cloud']))>
              <label for="d_cloud">Cloud background</label>
            </div>
          </div>
          <div class="field">
            <label for="d_note_title">Side notice title</label>
            <input id="d_note_title" type="text" name="data[note_title]" value="{{ $data['note_title'] ?? '' }}" maxlength="80" placeholder="Addresses — not published">
          </div>
          <div class="field full">
            <label for="d_note_body">Side notice text</label>
            <textarea id="d_note_body" name="data[note_body]" rows="4">{{ $data['note_body'] ?? '' }}</textarea>
          </div>
        @endif

        @if ($section->type === 'registration')
          <div class="field">
            <label for="d_eyebrow">Eyebrow (optional)</label>
            <input id="d_eyebrow" type="text" name="data[eyebrow]" value="{{ $data['eyebrow'] ?? '' }}" maxlength="80">
          </div>
        @endif

        <div class="field">
          <label for="visibility">Visibility</label>
          <select id="visibility" name="visibility">
            <option value="public" @selected(old('visibility', $section->visibility) === 'public')>Public</option>
            <option value="internal" @selected(old('visibility', $section->visibility) === 'internal')>Internal — never rendered</option>
          </select>
          @error('visibility')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="internal_note">Internal note</label>
          <textarea id="internal_note" name="internal_note" rows="2">{{ old('internal_note', $section->internal_note) }}</textarea>
          <div class="hint">Never displayed publicly.</div>
        </div>
      </div>

      <div class="form-actions">
        <button class="btn btn--primary" type="submit">Save section</button>
        <a class="btn btn--ghost" href="{{ route('admin.pages.edit', $page) }}">Back to page</a>
        <a class="btn btn--ghost" href="{{ route('admin.preview', $page->slug) }}" target="_blank" rel="noopener">Preview page ↗</a>
        @if (auth()->user()->isAdmin())
          <button class="btn btn--danger" type="submit"
                  formaction="{{ route('admin.sections.destroy', $section) }}"
                  onclick="return confirm('Delete this section permanently?');">Delete section</button>
        @endif
      </div>
    </form>
  </div>

  @if (!empty($history) && $history->isNotEmpty())
    <div class="panel">
      <h2>Section change history</h2>
      <ul class="history-list">
        @foreach ($history as $rev)
          <li>
            <span class="who">{{ $rev->user?->name ?? 'System' }}</span> {{ $rev->summary }}
            <span class="when"> — {{ $rev->created_at->format('Y-m-d H:i') }}</span>
          </li>
        @endforeach
      </ul>
    </div>
  @endif
@endsection
