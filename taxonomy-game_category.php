<?php

/**
 * Template: taxonomy-game_category.php  (FunaloMAX redesign)
 * CPT      : game
 * Taxonomy : game_category
 */

get_header();

$current_term   = get_queried_object();
$term_id        = $current_term->term_id;
$term_name      = $current_term->name;
$term_desc      = $current_term->description;
$parent_term_id = $current_term->parent;
$ancestors      = array_reverse(get_ancestors($term_id, 'game_category', 'taxonomy'));

/* Root parent category drives the card aspect ratio: Slot & E-Games use square
   (1/1) tiles, everything else keeps the default 111/140. */
$root_term_id = $ancestors[0] ?? $term_id;
$root_term    = get_term($root_term_id, 'game_category');
$root_slug    = ($root_term && ! is_wp_error($root_term)) ? $root_term->slug : '';
$square_cards = in_array($root_slug, ['slot', 'e-games'], true);

/* Optional category-specific filter layout. The existing archive remains the
   default unless this ACF toggle is explicitly enabled. */
$custom_filter_group = function_exists('get_field')
  ? (get_field('fnlmx_custom_filter_template', $current_term) ?: [])
  : [];
$has_custom_filter = ! empty($custom_filter_group['fnlmx_custom_game_filter']);
$custom_filter_rows = $has_custom_filter
  ? (array) ($custom_filter_group['fnlmx_custom_filter_repeater'] ?? [])
  : [];

/* Total game count (this term + descendants) */
$total_q = new WP_Query([
  'post_type'      => 'game',
  'tax_query'      => [[
    'taxonomy'         => 'game_category',
    'field'            => 'term_id',
    'terms'            => $term_id,
    'include_children' => true,
  ]],
  'posts_per_page' => 1,
  'fields'         => 'ids',
]);
$game_count = $total_q->found_posts;
wp_reset_postdata();

/* First 120 games for the grid, most active players first — ordering comes from
   fnlmx_game_order_args() so Load More (functions.php) stays in lockstep. The
   same number travels to the AJAX handler as data-per-page, so page 2 picks up
   exactly where the grid stopped. */
$grid_q = new WP_Query(array_merge([
  'post_type'      => 'game',
  'post_status'    => 'publish',
  'tax_query'      => [[
    'taxonomy'         => 'game_category',
    'field'            => 'term_id',
    'terms'            => $term_id,
    'include_children' => true,
  ]],
  'posts_per_page' => $has_custom_filter ? -1 : 120,
], fnlmx_game_order_args()));

/* Full title list behind the "View All" link. Rendered server-side (and only
   hidden with the `hidden` attribute) so the complete set of games in this
   category is crawlable from the archive, not just the 120 in the grid.

   Shares fnlmx_game_order_args() with the grid above, so the list reads in the
   same most-active-players-first order rather than alphabetically — the first
   names in the list are then the same games the grid leads with. */
$list_q = new WP_Query(array_merge([
  'post_type'              => 'game',
  'post_status'            => 'publish',
  'tax_query'              => [[
    'taxonomy'         => 'game_category',
    'field'            => 'term_id',
    'terms'            => $term_id,
    'include_children' => true,
  ]],
  'posts_per_page'         => -1,
  'no_found_rows'          => true,
  'update_post_term_cache' => false,
], fnlmx_game_order_args()));

/* ACF fields */
$sub_para  = function_exists('get_field') ? get_field('fnlmx_game_category_contents_subparagraph', $current_term) : '';
$icon_rows = function_exists('get_field') ? (get_field('fnlmx_game_category_icon_details_wrapper', $current_term) ?: []) : [];
$faq_rows  = function_exists('get_field') ? (get_field('fnlmx_game_category_faq_wrapper', $current_term) ?: []) : [];
/* WYSIWYG "About" copy — same panel layout as the About the Game block on single-game.php */
$about_html = function_exists('get_field') ? (get_field('fnlmx_game_category_about', $current_term) ?: '') : '';
$has_about  = ! empty(trim(strip_tags($about_html)));
/* About heading — ACF, falling back to "About {term_name}" */
$about_title = function_exists('get_field') ? trim((string) get_field('fnlmx_game_category_about_title', $current_term)) : '';
if ('' === $about_title) {
  $about_title = 'About ' . $term_name;
}

/* "Why Play" heading — ACF group, falling back to the generated copy */
$info_title_group = function_exists('get_field') ? (get_field('fnlmx_game_category_icon_details_title', $current_term) ?: []) : [];
$info_title_white     = trim((string) ($info_title_group['fnlmx_game_category_icon_white_title'] ?? ''));
$info_title_pink      = trim((string) ($info_title_group['fnlmx_game_category_icon_highlighted_title'] ?? ''));
$info_title_white_two = trim((string) ($info_title_group['fnlmx_game_category_icon_second_white_title_copy'] ?? ''));
$has_info_title = ('' !== $info_title_white || '' !== $info_title_pink || '' !== $info_title_white_two);

/* FAQ heading — ACF group, falling back to the generated copy */
$faq_title_group = function_exists('get_field') ? (get_field('fnlmx_game_category_faq_title', $current_term) ?: []) : [];
$faq_title_pink  = trim((string) ($faq_title_group['fnlmx_game_category_faq_highlighted_title'] ?? ''));
$faq_title_white = trim((string) ($faq_title_group['fnlmx_game_category_faq_white_title'] ?? ''));
$has_faq_title   = ('' !== $faq_title_pink || '' !== $faq_title_white);

$has_left  = !empty($icon_rows);
$has_right = !empty($faq_rows);

/* Pass to hero partial */
set_query_var('term',           $current_term);
set_query_var('term_name',      $term_name);
set_query_var('term_desc',      $term_desc);
set_query_var('parent_term_id', $parent_term_id);
set_query_var('ancestors',      $ancestors);
set_query_var('game_count',     $game_count);
?>
<style>
  /* Montserrat must load here: this template renders no block that imports it,
     so without this line every font-family rule below falls back to system sans.
     Same import single-game.php uses. */
  @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap');
  :root {
    --fm-bg: rgb(16, 14, 27);
    --fm-bg-2: rgb(4, 1, 19);
    --fm-card: rgba(26, 26, 26, .7);
    --fm-card-br: rgba(255, 255, 255, .1);
    --fm-text: #fff;
    --fm-muted: rgb(161, 161, 170);
    --fm-muted-2: rgb(126, 121, 132);
    --fm-pink:
      /*rgb(247, 29, 194)*/
      #ba001d;
    --fm-pink-2: rgb(214, 61, 74);
    --fm-hot: rgb(147, 0, 10);
    --fm-red: #ba001d;
  }

  .fm-page {
    background:
      /*var(--fm-bg)*/
      var(--bg-dark-3);
    color: var(--fm-text);
    font-family: 'Montserrat', system-ui, sans-serif;
  }

  .fm-container {
    max-width: 1280px;
    margin: 0 auto;
    padding: 0 24px;
  }

  /* HERO */
  .fm-hero {
    position: relative;
    min-height: 300px;
    overflow: hidden;
  }

  .fm-hero__bg {
    position: absolute;
    inset: 0 0 auto 0;
    height: 100%;
    background-size: cover;
    background-position: center;
  }

  .fm-hero__overlay {
    position: absolute;
    inset: 0;
    background:
      linear-gradient(90deg, #0E0E0E 0%, rgba(14, 14, 14, 0.62) 45%, rgba(14, 14, 14, 0.22) 75%, rgba(14, 14, 14, 0) 100%),
      linear-gradient(180deg, rgba(14, 14, 14, 0.12) 0%, rgba(14, 14, 14, 0.22) 100%);
  }

  .fm-hero__inner {
    position: relative;
    z-index: 2;
    max-width: 1280px;
    margin: 0 auto;
    padding: 25px 44px 60px;
  }

  .fm-bc {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #fff;
    font-size: 12px;
  }

  .fm-bc a {
    color: #fff;
    text-decoration: none;
    opacity: .85;
  }

  .fm-bc a:hover {
    color: var(--color-primary);
    opacity: 1;
  }

  .fm-bc__cur {
    font-weight: 700;
    color: var(--color-primary);
  }

  .fm-hero__title {
    font-weight: 700;
    font-size: clamp(32px, 4vw, 48px);
    line-height: 1.1;
    letter-spacing: -.02em;
    color: #fff;
    margin: 22px 0 38px;
    max-width: 672px;
  }

  .fm-hero__desc {
    font-size: 18px;
    line-height: 1.6;
    color: #FFFFFF;
    max-width: 705px;
    margin: 0;
  }

  /* GAMES GRID */
  .fm-custom-filters {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
    margin: 0 0 32px;
    padding: 20px;
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 12px;
    background: #1e1e1e;
  }

  .fm-custom-filters__search {
    width: 100%;
    min-height: 48px;
    align-self: end;
    margin-top: 20px;
    box-sizing: border-box;
    padding: 0 18px 0 48px;
    border: 1px solid rgba(255,255,255,.18);
    border-radius: 12px;
    outline: 0;
    background: #222426;
    color: #fff;
    font: inherit;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='22' height='22' viewBox='0 0 24 24' fill='none' stroke='%23999' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='m20 20-4-4'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: 16px center;
  }

  .fm-custom-filters__search:focus {
    border-color: var(--color-primary);
    box-shadow: 0 0 0 2px rgba(218, 0, 35, .2);
  }

  .fm-custom-filters__search::placeholder {
    color: rgba(255,255,255,.55);
  }

  .fm-custom-filter {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  .fm-custom-filter label {
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
  }

  .fm-custom-filter select {
    width: 100%;
    min-height: 42px;
    padding: 0 12px;
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 12px;
    background: #222426;
    color: #fff;
    font: inherit;
  }

  .fm-custom-filter__control {
    position: relative;
  }

  .fm-custom-filter select.fm-custom-filter__native {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    clip-path: inset(50%);
    white-space: nowrap;
  }

  .fm-custom-filter__toggle {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    min-height: 42px;
    padding: 0 14px;
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 12px;
    background: #222426;
    color: #fff;
    font: inherit;
    text-align: left;
    cursor: pointer;
  }

  .fm-custom-filter__toggle::after {
    width: 9px;
    height: 9px;
    border-right: 2px solid #fff;
    border-bottom: 2px solid #fff;
    transform: rotate(45deg) translateY(-3px);
    content: '';
  }

  .fm-custom-filter__control.is-open .fm-custom-filter__toggle {
    border-color: var(--color-primary);
  }

  .fm-custom-filter__control.is-open .fm-custom-filter__toggle::after {
    transform: rotate(225deg) translate(-2px, -1px);
  }

  .fm-custom-filter__menu {
    position: absolute;
    z-index: 20;
    top: calc(100% + 8px);
    right: 0;
    left: 0;
    display: none;
    max-height: 240px;
    overflow-y: auto;
    padding: 6px;
    border: 1px solid rgba(255,255,255,.16);
    border-radius: 14px;
    background: #1e2022;
    box-shadow: 0 12px 30px rgba(0,0,0,.45);
  }

  .fm-custom-filter__control.is-open .fm-custom-filter__menu {
    display: block;
  }

  .fm-custom-filter__option {
    display: block;
    width: 100%;
    padding: 12px 14px;
    border: 0;
    border-radius: 10px;
    background: transparent;
    color: rgba(255,255,255,.82);
    font: inherit;
    text-align: left;
    cursor: pointer;
  }

  .fm-custom-filter__option:hover,
  .fm-custom-filter__option.is-selected {
    background: rgba(255,255,255,.12);
    color: #fff;
  }

  .fm-custom-filters__empty {
    grid-column: 1 / -1;
    margin: 0;
    color: rgba(255,255,255,.7);
    text-align: center;
  }

  .fm-custom-filters__toggle {
    display: none;
  }

  .fm-custom-filters__toggle[hidden] {
    display: none !important;
  }

  .fm-games {
    padding: 56px 0 80px;
  }

  .fm-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 20px;
  }

  @media (max-width: 1024px) {
    .fm-custom-filters {
      grid-template-columns: 1fr;
    }

    .fm-custom-filters__search {
      grid-column: 1 / -1;
      grid-row: 1;
      margin-top: 0;
    }

    .fm-custom-filters > .fm-custom-filter:first-of-type {
      grid-column: 1 / -1;
      grid-row: 2;
    }

    .fm-custom-filters__toggle {
      grid-row: 3;
    }

    .fm-custom-filters__toggle {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      grid-column: 1 / -1;
      width: 100%;
      min-height: 48px;
      padding: 0 18px;
      border: 0;
      border-radius: 999px;
      background: var(--color-primary);
      color: #fff;
      font-family: inherit;
      font-size: 16px;
      font-weight: 700;
      line-height: 1;
      cursor: pointer;
    }

    .fm-custom-filters__toggle::after {
      content: '☷';
      color: #fff;
      font-size: 20px;
      line-height: 1;
      transform: rotate(90deg);
    }

    .fm-custom-filters.is-expanded .fm-custom-filters__toggle::after {
      content: '☷';
    }

    .fm-custom-filters .fm-custom-filter:nth-of-type(n + 2) {
      display: none;
    }

    .fm-custom-filters.is-expanded .fm-custom-filter:nth-of-type(n + 2) {
      display: flex;
    }

    .fm-grid {
      grid-template-columns: repeat(4, 1fr);
    }
  }

  @media (max-width: 640px) {
    .fm-grid {
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
    }

    .fm-bc {
      justify-content: center;
    }

    .fm-hero__title {
      text-align: center;
    }

    .fm-hero__desc {
      text-align: center;
      font-size: 12px;
      line-height: 1.65;
    }

    /* The side-to-side gradient does nothing once the copy is full-width
       and centred, so swap it for an even scrim behind the whole hero. */
    .fm-hero__overlay {
      background:
        linear-gradient(180deg, rgba(14, 14, 14, 0.55) 0%, rgba(14, 14, 14, 0.72) 55%, rgba(14, 14, 14, 0.82) 100%);
    }

    .fm-info__title,
    .fm-info__sub,
    .fm-faq-title {
      text-align: center;
    }

    /* Smaller Load More button on mobile */
    .fm-loadmore__label {
      font-size: 10px;
      padding: 10px 20px;
    }

    /* Smaller HOT badge on mobile 
    .fm-card__badge {
      top: 8px;
      left: 8px;
      padding: 2px 7px;
      font-size: 8px;
      line-height: 12px;
    }*/
  }

  .fm-card {
    position: relative;
    /* Query container so the badge scales with tile width, matching the
       games-listing block's .game-card. */
    container-type: inline-size;
    aspect-ratio: 111 / 140;
    border-radius: 12px;
    overflow: hidden;
    background: var(--fm-card);
    border: 1px solid var(--fm-card-br);
    text-decoration: none;
    display: block;
    transition: transform .3s ease, box-shadow .3s ease, border-color .3s ease;
  }

  /* Square tiles for Slot & E-Games categories */
  .fm-grid--square .fm-card {
    aspect-ratio: 1 / 1;
  }

  .fm-card:hover {
    transform: translateY(-4px);
  }

  /* The card display rule overrides the browser's default [hidden] rule. */
  .fm-games .fm-card[hidden] {
    display: none !important;
  }

  .fm-card__img {
    position: relative;
    z-index: 2;
    inset: 0;
    width: 100%;
    height: 100%;
    display: block;
    object-fit: cover;
    object-position: center;
  }

  .fm-card__blur {
    position: absolute;
    inset: 0;

    background-size: cover;
    background-position: center;

    filter: blur(30px);

    opacity: .7;

    z-index: 1;
  }

  .fm-card__fallback {
    position: absolute;
    inset: 1px;
    background: #1E1E1E;
    display: flex;
    align-items: center;
    justify-content: center;
    color: rgba(255, 255, 255, .2);
    font-size: 32px;
    font-weight: 700;
  }

  /* Match the baked-in game-name styling on real thumbnails: bottom-anchored,
     centered, white, uppercase, over a dark gradient. */
  .fm-card__fallback-name {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    padding: 28px 12px 10px;
    background: linear-gradient(to top, rgba(0, 0, 0, .85), transparent);
    color: #FFFFFF;
    font-family: 'Montserrat', sans-serif;
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    line-height: 1.2;
    text-align: center;
    overflow: hidden;
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
    line-clamp: 2;
  }

  /* Badge stack — HOT and DEMO sit one below the other in the top-left
     corner. Positioning lives here so individual badges just style the pill. */
  .fm-card__badges {
    position: absolute;
    top: clamp(0.25rem, 4cqi, 0.5rem);
    left: clamp(0.25rem, 4cqi, 0.5rem);
    z-index: 3;
    /* above .fm-card__img (z-index 2), otherwise the image paints over it */
    display: flex;
    flex-direction: column;
    /* stretch so both pills match the width of the widest one (DEMO) */
    align-items: stretch;
    gap: clamp(0.25rem, 2cqi, 0.375rem);
  }

  /* Sizing matches the games-listing block's .game-card__badge so the pill
     scales fluidly with the tile width (cqi = % of the card's inline size). */
  .fm-card__badge {
    padding: clamp(0.1rem, 1.6cqi, 0.2rem) clamp(0.25rem, 4cqi, 0.5rem);
    border-radius: clamp(0.2rem, 2.5cqi, 0.3rem);
    background: var(--color-primary);
    color: #fff;
    font-size: clamp(0.5rem, 6cqi, 0.7rem);
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: .04em;
    /* Centered text; the wrapper's align-items:stretch makes HOT and DEMO
       share the same width regardless of label length. */
    text-align: center;
  }

  .fm-card__title {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    padding: 28px 12px 10px;
    background: linear-gradient(to top, rgba(0, 0, 0, .85), transparent);
    color: #fff;
    font-size: 13px;
    font-weight: 600;
    margin: 0;
  }

  .fm-viewall {
    display: flex;
    justify-content: center;
    margin-top: 48px;
    flex-wrap: wrap;
    gap: 16px;
  }

  /* The SVG (.fm-loadmore__shape) is the button background, filled via `color`
     (fill: currentColor); .fm-loadmore__label sits on top. */
  .fm-viewall .fm-loadmore {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    background: none;
    padding: 0;
    color: var(--color-primary); /* fills the SVG shape */
    --decoration: #ffffff; /* bottom-right accent triangle */
    font-family: inherit;
    text-decoration: none;
    cursor: pointer;
    isolation: isolate;
    transition: transform .2s ease, opacity .25s;
  }

  .fm-loadmore__shape {
    position: absolute;
    inset: 0;
    z-index: 0;
    display: block;
    width: 100%;
    height: 100%;
    pointer-events: none;
  }

  .fm-loadmore__label {
    position: relative;
    z-index: 1; /* above the shape */
    padding: 16px 32px;
    font-size: 14px;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: #fff;
    white-space: nowrap;
  }

  .fm-viewall .fm-loadmore:hover {
    transform: translateY(-5px);
  }

  .fm-viewall .fm-loadmore[disabled] {
    opacity: .6;
    cursor: default;
    transform: none;
  }

  /* Section header above the grid — title left, "View All" right. Mirrors
     .sg-related-hd / .sg-viewall in single-game.php so the two templates read
     the same. */
  .fm-games-hd {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.25rem;
    gap: 1rem;
  }

  .fm-games-hd span {
    font-family: 'Montserrat', sans-serif;
    font-size: 16px;
    color: #fff;
    letter-spacing: -0.4px;
    margin: 0;
    text-transform: uppercase;
    font-weight: 400;
  }

  .fm-viewall-link {
    font-family: 'Montserrat', sans-serif;
    font-size: 16px;
    font-weight: 400;
    text-transform: uppercase;
    color: var(--color-primary);
    text-decoration: none;
    background: none;
    border: none;
    padding: 0;
    cursor: pointer;
    white-space: nowrap;
  }

  .fm-viewall-link:hover {
    color: #fff;
  }

  /* Once the list is open the link has nothing left to do. */
  .fm-viewall-link[aria-expanded="true"] {
    display: none;
  }

  /* Same step-down single-game.php applies to .sg-related-hd span / .sg-viewall,
     so the two headers stay the same size on a phone. */
  @media (max-width: 600px) {
    .fm-games-hd span,
    .fm-viewall-link {
      font-size: 14px;
    }
  }

  /* ── FULL GAME LIST (SEO) ──
     Plain text links to every game in the category. Collapsed with the `hidden`
     attribute rather than removed, so the markup ships in the HTML response. */
  .fm-fulllist {
    margin-top: 40px;
    padding: 28px;
    border: 1px solid rgba(255, 255, 255, .12);
    border-radius: 12px;
    background: #1E1E1E;
    /*background: rgba(255, 255, 255, .03);*/
  }

  .fm-fulllist[hidden] {
    display: none;
  }

  .fm-fulllist__title {
    margin: 0 0 20px;
    font-family: 'Montserrat', sans-serif;
    font-size: 1.05rem;
    font-weight: 700;
    color: #fff;
    text-transform: uppercase;
    letter-spacing: .04em;
  }

  .fm-fulllist__grid {
    list-style: disc;
    margin: 0;
    padding: 0;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 10px 24px;
  }

  /* The markers need room inside the grid cell; `list-style-position: inside`
     would collapse them against the text on wrapped titles. */
  .fm-fulllist__item {
    margin-left: 1.15em;
    padding-left: .15em;
    color: var(--color-primary, rgba(255, 255, 255, .45));
  }

  .fm-fulllist__link {
    /* inline-block, not block: a block link fills the whole grid cell, so the
       hover state reads as a column-wide bar instead of hugging the title. */
    display: inline-block;
    font-family: 'Montserrat', sans-serif;
    font-size: .88rem;
    line-height: 1.5;
    color: rgba(255, 255, 255, .72);
    text-decoration: none;
    transition: color .2s ease;
  }

  .fm-fulllist__link:hover,
  .fm-fulllist__link:focus-visible {
    color: var(--color-hyperlink);
    /*color: #fff;*/
    text-decoration: underline;
  }

  /* WHY / QUICK GUIDE */
  .fm-info {
    background: rgb(30 30 30 / 50%);
    padding: 80px 0;
  }

  .fm-info__grid {
    display: grid;
    grid-template-columns: 1fr 1px 1fr;
    gap: 60px;
    align-items: start;
  }

  /* one side only → single column full width */
  .fm-info__grid--full {
    grid-template-columns: 1fr;
  }

  .fm-info__grid--full .fm-info__divider {
    display: none;
  }

  @media (max-width: 900px) {
    .fm-info__grid {
      grid-template-columns: 1fr;
      gap: 48px;
    }

    .fm-info__divider {
      display: none;
    }
  }

  .fm-info__divider {
    width: 1px;
    background: linear-gradient(to bottom, transparent, rgba(255, 255, 255, .12), transparent);
    align-self: stretch;
  }

  /* Whichever of the two info columns is shorter gets pinned while the taller
     one scrolls past. The .fm-info__sticky class is applied by JS at runtime
     (desktop only) to whichever column measures shorter. */
  @media (min-width: 901px) {
    .fm-info__sticky {
      position: sticky;
      top: 100px;
      align-self: start;
    }
  }

  .fm-info h2 {
    font-weight: 700;
    font-size: clamp(28px, 3.2vw, 40px);
    line-height: 1.15;
    letter-spacing: -.012em;
    margin: 0 0 16px;
    color: #fff;
    text-transform: uppercase;
  }

  .fm-info h2 .fm-pink {
    color: var(--fm-pink);
  }

  .fm-info__sub {
    color: var(--fm-muted-2);
    font-family: 'Montserrat', sans-serif;
    font-size: 15px;
    line-height: 1.55;
    margin: 0 0 32px;
  }

  .fm-feat {
    display: flex;
    flex-direction: column;
    gap: 28px;
  }

  .fm-feat__row {
    display: flex;
    align-items: center;
    gap: 24px;
  }

  /* On narrow screens the copy wraps to several lines, so top-align the icon
     with the heading instead of centring it against the whole block. */
  @media (max-width: 640px) {
    .fm-feat__row {
      align-items: flex-start;
    }
  }

  .fm-feat__icon {
    width: 71px;
    height: 73px;
    flex-shrink: 0;
    background-size: contain;
    background-repeat: no-repeat;
    background-position: center;
  }

  .fm-feat__txt h3 {
    font-family: 'Montserrat', sans-serif;
    font-weight: 700;
    font-size: 17px;
    color: rgb(183, 183, 184);
    margin: 0 0 8px;
    text-transform: uppercase;
    letter-spacing: .02em;
  }

  .fm-feat__txt p {
    font-family: 'Montserrat', sans-serif;
    font-size: 15px;
    color: var(--fm-muted-2);
    margin: 0;
  }

  /* FAQ */
  .fm-faq {
    display: flex;
    flex-direction: column;
    gap: 14px;
    margin-top: 24px;
  }

  .fm-faq details {
    background: #1E1E1E;
    border: 1px solid rgb(28, 16, 43);
    border-radius: 8px;
    overflow: hidden;
    transition: border-color .2s;
  }

  .fm-faq details[open] {
    border-color: #ba001d5e;
    border-radius: 13px 10px 6px 7px;
  }

  .fm-faq details:hover {
    border-color: #ba001d5e;
  }

  .fm-faq summary {
    list-style: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 22px 24px;
    font-family: 'Montserrat', sans-serif;
    font-weight: 700;
    font-size: 19px;
    color: rgb(202, 202, 203);
    user-select: none;
  }

  .fm-faq summary::-webkit-details-marker {
    display: none;
  }

  .fm-faq summary .fm-faq__ico {
    width: 32px;
    height: 32px;
    flex-shrink: 0;
    background-size: contain;
    background-repeat: no-repeat;
    background-position: center;
    color: rgb(186, 85, 211);
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .fm-faq summary .fm-faq__chev {
    margin-left: auto;
    transition: transform .3s ease;
    color: var(--fm-muted-2);
  }

  .fm-faq details[open] summary .fm-faq__chev {
    transform: rotate(90deg);
  }

  .fm-faq__body {
    font-family: 'Montserrat', sans-serif;
    font-size: 15px;
    line-height: 1.55;
    color: var(--fm-muted-2);
    padding: 0 24px 0 74px;
    /* smooth open/close via grid trick */
    display: grid;
    grid-template-rows: 0fr;
    transition: grid-template-rows .3s ease, padding-bottom .3s ease;
  }

  .fm-faq__body-inner {
    overflow: hidden;
  }

  details[open] .fm-faq__body {
    grid-template-rows: 1fr;
    padding-bottom: 22px;
  }

  /* NEED HELP */
  .fm-help {
    position: relative;
    min-height: 377px;
    overflow: hidden;
  }

  .fm-help__bg {
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center;
  }

  .fm-help__inner {
    position: relative;
    z-index: 2;
    max-width: 1280px;
    margin: 0 auto;
    padding: 64px 76px;
  }

  .fm-help h2 {
    font-weight: 700;
    font-size: 24px;
    line-height: 1.2;
    text-transform: uppercase;
    margin: 0 0 32px;
    color: #fff;
    max-width: 600px;
  }

  .fm-help p {
    font-size: 16px;
    line-height: 1.5;
    color: rgb(203, 213, 225);
    max-width: 600px;
    margin: 0 0 40px;
  }

  .fm-help__actions {
    display: flex;
    gap: 22px;
    flex-wrap: wrap;
  }

  .fm-btn-pink {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 20px;
    height: 44px;
    min-width: 154px;
    border-radius: 8px;
    background: linear-gradient(var(--fm-pink-2) 0%, var(--fm-pink) 100%);
    color: #fff;
    font-weight: 700;
    font-size: 16px;
    text-decoration: none;
    letter-spacing: -.02em;
    transition: transform .2s, box-shadow .2s;
  }

  .fm-btn-pink:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(247, 29, 194, .4);
  }

  .fm-btn-ghost {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 20px;
    height: 44px;
    min-width: 154px;
    border-radius: 8px;
    border: 1px solid rgb(51, 65, 85);
    color: #fff;
    font-weight: 700;
    font-size: 12px;
    text-decoration: none;
    transition: background .2s;
  }

  .fm-btn-ghost:hover {
    background: rgba(255, 255, 255, .05);
  }

  /* ACF content sections (kept from original) */
  .fm-content-block {
    padding: 60px 0;
    background: var(--fm-bg);
  }

  .fm-content-card {
    background: rgba(255, 255, 255, .03);
    border: 1px solid var(--fm-card-br);
    border-radius: 20px;
    padding: 32px;
    font-family: 'Montserrat', sans-serif;
    color: rgba(255, 255, 255, .75);
    line-height: 1.7;
  }

  .fm-content-card h2,
  .fm-content-card h3 {
    color: #fff;
    font-family: 'Montserrat', sans-serif;
  }

  /* ── ABOUT PANEL (mirrors .sg-main / .sg-panel on single-game.php) ── */
  .fm-about {
    padding: 40px 0;
  }

  /* Colors are pinned to the same literals single-game.php sets on :root
     (--bg-dark-2 is #231F33 globally, so inheriting it would tint the card
     purple instead of matching the About the Game panel). */
  .fm-about__wrap {
    background: #1E1E1E;
    border: 1px solid rgba(255, 255, 255, .08);
    border-radius: .875rem;
    padding: 1.75rem 2rem;
  }

  .fm-about__hd {
    display: flex;
    align-items: flex-start;
    gap: .65rem;
    padding-bottom: 1rem;
    margin-bottom: 1.5rem;
    border-bottom: 1px solid rgba(255, 255, 255, .08);
  }

  .fm-about__hd svg {
    width: clamp(22px, 2.6vw, 32px);
    height: clamp(22px, 2.6vw, 32px);
    color: #BA001D;
    flex-shrink: 0;
    /* nudge onto the first line's optical centre */
    margin-top: .15em;
  }

  .fm-about__hd h2 {
    font-family: 'Montserrat', sans-serif;
    font-size: clamp(20px, 3.2vw, 32px);
    line-height: 1.15;
    font-weight: 700;
    color: #fff;
    margin: 0;
    text-transform: uppercase;
    letter-spacing: -.012em;
    /* let a long title wrap inside the flex row instead of overflowing */
    min-width: 0;
    overflow-wrap: anywhere;
    word-break: break-word;
  }

  .fm-about__content {
    font-family: 'Montserrat', sans-serif;
    font-size: .9rem;
    line-height: 1.8;
    color: rgba(255, 255, 255, .7);
    overflow: hidden;
    max-height: 8.5em;
    transition: max-height .45s ease;
  }

  .fm-about__content p {
    margin: 0 0 1rem;
  }

  .fm-about__content p:last-child {
    margin-bottom: 0;
  }

  .fm-about__content ul,
  .fm-about__content ol {
    margin: 0 0 1rem;
    padding-left: 1.5rem;
  }

  .fm-about__content ul {
    list-style: disc;
  }

  .fm-about__content ol {
    list-style: decimal;
  }

  .fm-about__content li {
    margin-bottom: .35rem;
  }

  .fm-about__content ul li::marker {
    color: #BA001D;
  }

  .fm-about__toggle {
    margin-top: 1.25rem;
    background: transparent;
    border: none;
    cursor: pointer;
    color: rgba(255, 255, 255, .6);
    font-family: 'Montserrat', sans-serif;
    font-size: .82rem;
    font-weight: 600;
    padding: 0;
    letter-spacing: .04em;
    text-transform: uppercase;
    transition: color .2s;
  }

  .fm-about__toggle:hover {
    color: #fff;
  }
</style>

<div class="fm-page">

  <?php get_template_part('template-parts/game-category-hero'); ?>

  <!-- GAMES GRID -->
  <?php if ($grid_q->have_posts()) : ?>
  <section class="fm-games">
    <div class="fm-container">
        <?php if ( $has_custom_filter && $custom_filter_rows ) : ?>
          <div class="fm-custom-filters" aria-label="Filter games">
            <?php foreach ( $custom_filter_rows as $index => $filter_row ) :
              $filter_title = trim((string) ($filter_row['fnlmx_filter_option_title'] ?? ''));
              $filter_options = (array) ($filter_row['fnlmx_filter_option_repeater'] ?? []);
              if ( '' === $filter_title || ! $filter_options ) continue;
              $select_id = 'fm-custom-filter-' . (int) $index;
            ?>
              <div class="fm-custom-filter">
                <label for="<?php echo esc_attr($select_id); ?>"><?php echo esc_html($filter_title); ?></label>
                <div class="fm-custom-filter__control">
                  <select id="<?php echo esc_attr($select_id); ?>" data-custom-filter-index="<?php echo esc_attr($index); ?>">
                  <option value="">All</option>
                  <?php foreach ( $filter_options as $option_row ) :
                    $option = trim((string) ($option_row['fnlmx_filter_option_items'] ?? ''));
                    if ( '' === $option ) continue;
                  ?>
                    <option value="<?php echo esc_attr($option); ?>"><?php echo esc_html($option); ?></option>
                  <?php endforeach; ?>
                  </select>
                </div>
              </div>
            <?php endforeach; ?>
            <input type="search" class="fm-custom-filters__search" placeholder="Search Games" aria-label="Search games">
            <button type="button" class="fm-custom-filters__toggle" aria-expanded="false">Filters</button>
          </div>
        <?php endif; ?>
        <?php if ($list_q->have_posts()) : ?>
          <div class="fm-games-hd">
            <span>All <?php echo esc_html(fnlmx_games_label($term_name)); ?></span>
            <button
              type="button"
              class="fm-viewall-link"
              id="fm-fulllist-toggle"
              aria-expanded="false"
              aria-controls="fm-fulllist">See Full List &rarr;</button>
          </div>
        <?php endif; ?>

        <div class="fm-grid<?php echo $square_cards ? ' fm-grid--square' : ''; ?>">
          <?php while ($grid_q->have_posts()) : $grid_q->the_post();
            $card_filter_values = [];
            if ( $has_custom_filter && function_exists('get_field') ) {
              $game_filter_group = get_field('fnlmx_parent_category_custom_filter', get_the_ID()) ?: [];
              if ( ! empty($game_filter_group['fnlmx_have_category_custom_game_filter']) ) {
                $card_filter_values = array_map(
                  static function ( $value ) {
                    return trim((string) (is_array($value) ? reset($value) : $value));
                  },
                  [
                    $game_filter_group['fnlmx_first_custom_filter_values'] ?? '',
                    $game_filter_group['fnlmx_second_custom_filter_values'] ?? '',
                    $game_filter_group['fnlmx_third_custom_filter_values'] ?? '',
                  ]
                );
              }
            }
            fnlmx_game_card_template(get_the_ID(), $card_filter_values);
          endwhile;
          wp_reset_postdata(); ?>
        </div>

        <div class="fm-viewall">
        <?php if (!$has_custom_filter && $game_count > 120) : ?>
            <button
              type="button"
              class="fm-loadmore"
              data-term="<?php echo esc_attr($term_id); ?>"
              data-page="1"
              data-per-page="120"
              data-ajax="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
              data-nonce="<?php echo esc_attr(wp_create_nonce('fnlmx_load_more')); ?>">
              <svg aria-hidden="true" class="fm-loadmore__shape" viewBox="0 0 148 42" preserveAspectRatio="none" fill="none" xmlns="http://www.w3.org/2000/svg">
                <g clip-path="url(#fm-loadmore-shape)">
                  <path d="M148 30.4 L136.4 42 H0 V7 L7 0 H148 V30.4 Z" fill="currentColor"></path>
                  <path d="M148 34 V42 H140 L148 34 Z" fill="var(--decoration, currentColor)"></path>
                </g>
                <defs><clipPath id="fm-loadmore-shape"><rect width="148" height="42" fill="white"></rect></clipPath></defs>
              </svg>
              <span class="fm-loadmore__label">Load More <?php echo esc_html(fnlmx_games_label($term_name)); ?></span>
            </button>
        <?php endif; ?>
        </div>

        <?php if ($list_q->have_posts()) : ?>
          <div class="fm-fulllist" id="fm-fulllist" hidden>
            <h2 class="fm-fulllist__title"><?php echo esc_html(fnlmx_games_label($term_name)); ?> List (<?php echo esc_html(number_format_i18n($list_q->post_count)); ?>)</h2>
            <ul class="fm-fulllist__grid">
              <?php while ($list_q->have_posts()) : $list_q->the_post(); ?>
                <li class="fm-fulllist__item">
                  <a class="fm-fulllist__link" href="<?php echo esc_url(get_permalink()); ?>"><?php echo esc_html(get_the_title()); ?></a>
                </li>
              <?php endwhile;
              wp_reset_postdata(); ?>
            </ul>

          </div>
        <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- ABOUT -->
  <?php if ($has_about) : ?>
    <section class="fm-about">
      <div class="fm-container">
        <div class="fm-about__wrap">
          <div class="fm-about__hd">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
              stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10" />
              <line x1="12" y1="8" x2="12" y2="12" />
              <line x1="12" y1="16" x2="12.01" y2="16" />
            </svg>
            <h2><?php echo esc_html($about_title); ?></h2>
          </div>
          <div class="fm-about__content" id="fm-about-body">
            <?php echo wp_kses_post($about_html); ?>
          </div>
          <button type="button" class="fm-about__toggle" id="fm-about-toggle"
            data-more="Read More" data-less="Read Less">Read More</button>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- FAQ SCHEMA (JSON-LD) — built from the same ACF rows the accordion renders -->
  <?php if ($has_right) :
    $faq_schema_items = [];
    foreach ($faq_rows as $faq) {
      $q = trim(wp_strip_all_tags($faq['fnlmx_game_category_faq_question'] ?? ''));
      $a = trim(wp_strip_all_tags($faq['fnlmx_game_category_faq_answer'] ?? '', true));
      if ($q === '' || $a === '') continue; // Google rejects empty Q/A pairs
      $faq_schema_items[] = [
        '@type'          => 'Question',
        'name'           => $q,
        'acceptedAnswer' => [
          '@type' => 'Answer',
          'text'  => $a,
        ],
      ];
    }
    if ($faq_schema_items) :
      $faq_term_link = get_term_link($current_term);
      $faq_schema = [
        '@context'   => 'https://schema.org',
        '@type'      => 'FAQPage',
        '@id'        => (is_wp_error($faq_term_link) ? '' : $faq_term_link) . '#faq',
        'mainEntity' => $faq_schema_items,
      ];
  ?>
    <script type="application/ld+json">
      <?php echo wp_json_encode($faq_schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>
    </script>
  <?php endif;
  endif; ?>

  <!-- WHY PLAY / QUICK GUIDE -->
  <?php if ($has_left || $has_right) : ?>
    <section class="fm-info">
      <div class="fm-container">

        <?php
        $grid_class = 'fm-info__grid';
        if ($has_left xor $has_right) $grid_class .= ' fm-info__grid--full';
        ?>
        <div class="<?php echo esc_attr($grid_class); ?>">

          <!-- LEFT: Why Play -->
          <?php if ($has_left) : ?>
            <div>
              <h2 class="fm-info__title">
                <?php if ($has_info_title) : ?>
                  <?php if ('' !== $info_title_white) : ?><?php echo esc_html($info_title_white); ?> <?php endif; ?>
                  <?php if ('' !== $info_title_pink) : ?><span class="fm-pink"><?php echo esc_html($info_title_pink); ?></span> <?php endif; ?>
                  <?php if ('' !== $info_title_white_two) : ?><?php echo esc_html($info_title_white_two); ?><?php endif; ?>
                <?php else : ?>
                  Why Play <span class="fm-pink"><?php echo esc_html(strtoupper($term_name)); ?><br>
                  Games</span> with Us
                <?php endif; ?>
              </h2>

              <?php if ($sub_para) : ?>
                <p class="fm-info__sub"><?php echo esc_html($sub_para); ?></p>
              <?php endif; ?>

              <div class="fm-feat">
                <?php foreach ($icon_rows as $row) :
                  $icon_img = $row['fnlmx_game_category_content_icon'] ?? [];
                  $icon_url = $icon_img['url'] ?? '';
                  if (!$icon_url) {
                    $icon_url = get_theme_file_uri('/assets/images/category-template/default_feature_circle_icon.svg');
                  }
                  $subtitle = $row['fnlmx_game_category_content_subtitle'] ?? '';
                  $supara   = $row['fnlmx_game_category_content_suparagraph'] ?? '';
                ?>
                  <div class="fm-feat__row">
                    <div class="fm-feat__icon" style="background-image:url('<?php echo esc_url($icon_url); ?>');">
                    </div>
                    <div class="fm-feat__txt">
                      <?php if ($subtitle) : ?><h3><?php echo esc_html($subtitle); ?></h3><?php endif; ?>
                      <?php if ($supara) : ?><p><?php echo esc_html($supara); ?></p><?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

          <?php if ($has_left && $has_right) : ?>
            <div class="fm-info__divider"></div>
          <?php endif; ?>

          <!-- RIGHT: Quick Guide FAQ -->
          <?php if ($has_right) : ?>
            <div>
              <h2 class="fm-faq-title">
                <?php if ($has_faq_title) : ?>
                  <?php if ('' !== $faq_title_pink) : ?><span class="fm-pink"><?php echo esc_html($faq_title_pink); ?></span><?php endif; ?>
                  <?php if ('' !== $faq_title_pink && '' !== $faq_title_white) : ?><br><?php endif; ?>
                  <?php if ('' !== $faq_title_white) : ?><?php echo esc_html($faq_title_white); ?><?php endif; ?>
                <?php else : ?>
                  <span class="fm-pink"><?php echo esc_html(strtoupper($term_name)); ?> Games</span><br>Quick Guide
                <?php endif; ?>
              </h2>

              <div class="fm-faq">
                <?php foreach ($faq_rows as $idx => $faq) :
                  $faq_icon_img = $faq['fnlmx_game_category_faq_icon'] ?? [];
                  $faq_icon_url = $faq_icon_img['url'] ?? '';
                  if (!$faq_icon_url) {
                    $faq_icon_url = get_theme_file_uri('/assets/images/category-template/Red-question-mark-icon.svg');
                  }
                  $question     = $faq['fnlmx_game_category_faq_question'] ?? '';
                  $answer       = $faq['fnlmx_game_category_faq_answer'] ?? '';
                ?>
                  <details <?php echo $idx === 0 ? 'open' : ''; ?>>
                    <summary>
                      <span class="fm-faq__ico" style="background-image:url('<?php echo esc_url($faq_icon_url); ?>');">
                      </span>
                      <?php echo esc_html($question); ?>
                      <svg class="fm-faq__chev" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6" />
                      </svg>
                    </summary>
                    <div class="fm-faq__body">
                      <div class="fm-faq__body-inner">
                        <?php echo wp_kses_post($answer); ?>
                      </div>
                    </div>
                  </details>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- CTA SECTION -->
  <section class="fm-help">
    <?php echo do_shortcode('[fnlmx_cta]'); ?>
  </section>

</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    // Load More games
    const loadMoreBtn = document.querySelector('.fm-loadmore');
    if (loadMoreBtn) {
      const grid = document.querySelector('.fm-games .fm-grid');
      const label = loadMoreBtn.querySelector('.fm-loadmore__label') || loadMoreBtn;
      const original = label.textContent.trim();

      loadMoreBtn.addEventListener('click', async () => {
        const nextPage = parseInt(loadMoreBtn.dataset.page, 10) + 1;

        loadMoreBtn.disabled = true;
        label.textContent = 'Loading…';

        const body = new URLSearchParams({
          action: 'fnlmx_load_more_games',
          nonce: loadMoreBtn.dataset.nonce,
          term_id: loadMoreBtn.dataset.term,
          page: nextPage,
          per_page: loadMoreBtn.dataset.perPage,
        });

        try {
          const res = await fetch(loadMoreBtn.dataset.ajax, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString(),
          });
          const json = await res.json();

          if (json.success && json.data.html) {
            grid.insertAdjacentHTML('beforeend', json.data.html);
            loadMoreBtn.dataset.page = nextPage;
          }

          if (!json.success || !json.data.has_more) {
            loadMoreBtn.remove();
          } else {
            loadMoreBtn.disabled = false;
            label.textContent = original;
          }
        } catch (err) {
          loadMoreBtn.disabled = false;
          label.textContent = original;
        }
      });
    }

    /* Full game list reveal — one-way: the link shows the list and then takes
       itself out of the flow. The list is in the DOM either way, so the markup
       ships in the HTML response whether or not anyone clicks. */
    const fullListBtn = document.getElementById('fm-fulllist-toggle');
    const fullList = document.getElementById('fm-fulllist');
    if (fullListBtn && fullList) {
      fullListBtn.addEventListener('click', () => {
        fullList.hidden = false;
        fullListBtn.setAttribute('aria-expanded', 'true');
        fullList.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      });
    }

    /* About "Read More" toggle — same two-frame collapse as single-game.php so
       the animation runs at the same speed in both directions. */
    const aboutBody = document.getElementById('fm-about-body');
    const aboutBtn = document.getElementById('fm-about-toggle');
    if (aboutBody && aboutBtn) {
      if (aboutBody.scrollHeight <= aboutBody.clientHeight + 4) {
        aboutBtn.style.display = 'none';
        aboutBody.style.maxHeight = 'none';
      } else {
        let isOpen = false;
        aboutBtn.addEventListener('click', () => {
          if (!isOpen) {
            aboutBody.style.maxHeight = aboutBody.scrollHeight + 'px';
            aboutBtn.textContent = aboutBtn.dataset.less;
            isOpen = true;
          } else {
            aboutBody.style.maxHeight = aboutBody.scrollHeight + 'px';
            requestAnimationFrame(() => {
              requestAnimationFrame(() => {
                aboutBody.style.maxHeight = '8.5em';
              });
            });
            aboutBtn.textContent = aboutBtn.dataset.more;
            isOpen = false;
          }
        });
      }
    }

    /* Category-specific ACF filters. Each game card carries the three selected
       values from Game Data, so filtering stays instant and scoped to this
       category archive. */
    const customFilters = document.querySelector('.fm-custom-filters');
    if (customFilters) {
      const cards = [...document.querySelectorAll('.fm-games .fm-card')];
      const selects = [...customFilters.querySelectorAll('select[data-custom-filter-index]')];
      const search = customFilters.querySelector('.fm-custom-filters__search');
      const filtersToggle = customFilters.querySelector('.fm-custom-filters__toggle');
      const grid = document.querySelector('.fm-games .fm-grid');

      if (filtersToggle && selects.length < 2) {
        filtersToggle.hidden = true;
      } else {
        filtersToggle?.addEventListener('click', () => {
          const expanded = customFilters.classList.toggle('is-expanded');
          filtersToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        });
      }

      selects.forEach((select) => {
        select.classList.add('fm-custom-filter__native');
        const control = select.closest('.fm-custom-filter__control');
        if (!control) return;

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'fm-custom-filter__toggle';
        toggle.setAttribute('aria-haspopup', 'listbox');
        toggle.setAttribute('aria-expanded', 'false');

        const menu = document.createElement('div');
        menu.className = 'fm-custom-filter__menu';
        menu.setAttribute('role', 'listbox');

        [...select.options].forEach((option) => {
          const item = document.createElement('button');
          item.type = 'button';
          item.className = 'fm-custom-filter__option';
          item.dataset.value = option.value;
          item.textContent = option.textContent;
          item.setAttribute('role', 'option');
          item.addEventListener('click', () => {
            select.value = option.value;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            control.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
          });
          menu.appendChild(item);
        });

        const syncControl = () => {
          const current = select.options[select.selectedIndex];
          toggle.firstChild?.remove();
          toggle.insertBefore(document.createTextNode(current?.textContent || 'All'), toggle.firstChild);
          menu.querySelectorAll('.fm-custom-filter__option').forEach((item) => {
            const selected = item.dataset.value === select.value;
            item.classList.toggle('is-selected', selected);
            item.setAttribute('aria-selected', selected ? 'true' : 'false');
          });
        };

        toggle.addEventListener('click', () => {
          customFilters.querySelectorAll('.fm-custom-filter__control.is-open').forEach((openControl) => {
            if (openControl === control) return;
            openControl.classList.remove('is-open');
            openControl.querySelector('.fm-custom-filter__toggle')?.setAttribute('aria-expanded', 'false');
          });
          const open = control.classList.toggle('is-open');
          toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        select.addEventListener('change', syncControl);
        syncControl();
        control.append(toggle, menu);
      });

      document.addEventListener('click', (event) => {
        if (event.target.closest('.fm-custom-filter__control')) return;
        customFilters.querySelectorAll('.fm-custom-filter__control.is-open').forEach((control) => {
          control.classList.remove('is-open');
          control.querySelector('.fm-custom-filter__toggle')?.setAttribute('aria-expanded', 'false');
        });
      });

      const emptyMessage = document.createElement('p');
      emptyMessage.className = 'fm-custom-filters__empty';
      emptyMessage.textContent = 'No games match the selected filters.';
      emptyMessage.hidden = true;
      grid?.appendChild(emptyMessage);

      const applyFilters = () => {
        const selected = selects.map((select) => select.value.trim().toLowerCase());
        const searchTerm = (search?.value || '').trim().toLowerCase();
        let visible = 0;

        cards.forEach((card) => {
          let values = [];
          try {
            values = JSON.parse(card.dataset.customFilterValues || '[]');
          } catch (error) {
            values = [];
          }

          const matchesFilters = selected.every((value, index) => {
            return !value || String(values[index] || '').trim().toLowerCase() === value;
          });
          const title = (card.getAttribute('aria-label') || card.textContent || '').trim().toLowerCase();
          const matchesSearch = !searchTerm || title.includes(searchTerm);
          const matches = matchesFilters && matchesSearch;
          card.hidden = !matches;
          if (matches) visible++;
        });

        emptyMessage.hidden = visible !== 0;
      };

      selects.forEach((select) => select.addEventListener('change', applyFilters));
      search?.addEventListener('input', applyFilters);
    }

    // Sticky info column: pin whichever of the two columns is shorter while
    // the taller one scrolls (desktop only, when both columns are present).
    const infoGrid = document.querySelector('.fm-info__grid:not(.fm-info__grid--full)');
    if (infoGrid) {
      const cols = infoGrid.querySelectorAll(':scope > div:not(.fm-info__divider)');
      if (cols.length === 2) {
        const desktop = window.matchMedia('(min-width: 901px)');
        const applySticky = () => {
          cols.forEach(c => c.classList.remove('fm-info__sticky'));
          if (!desktop.matches) return;
          const shorter = cols[0].offsetHeight <= cols[1].offsetHeight ? cols[0] : cols[1];
          shorter.classList.add('fm-info__sticky');
        };
        applySticky();
        window.addEventListener('resize', applySticky);
      }
    }

    document.querySelectorAll('.fm-faq').forEach(faq => {
      const items = faq.querySelectorAll('details');

      items.forEach(detail => {
        detail.querySelector('summary').addEventListener('click', e => {
          e.preventDefault();

          const isOpen = detail.hasAttribute('open');

          // Close all siblings first
          items.forEach(d => d.removeAttribute('open'));

          // If it wasn't open, open it
          if (!isOpen) detail.setAttribute('open', '');
        });
      });
    });
  });
</script>

<?php get_footer(); ?>
