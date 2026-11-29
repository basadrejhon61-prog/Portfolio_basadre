<?php
/**
 * Visitor feedback system (live message wall, no ratings).
 *
 * Loaded from functions.php with ONE line:
 *     require_once get_template_directory() . '/feedback-system.php';
 */
if (!defined('ABSPATH')) { exit; }

if (!defined('PF_FEEDBACK_AUTO_APPROVE')) { define('PF_FEEDBACK_AUTO_APPROVE', true); }
if (!defined('PF_FEEDBACK_MAX_CHARS'))    { define('PF_FEEDBACK_MAX_CHARS', 300); }
if (!defined('PF_FEEDBACK_NOTIFY'))       { define('PF_FEEDBACK_NOTIFY', false); }

/* ---------- post type (private, only visible in admin) ---------- */
add_action('init', function () {
  register_post_type('pf_feedback', [
    'labels' => [
      'name'          => 'Feedback',
      'singular_name' => 'Feedback',
      'menu_name'     => 'Feedback',
      'all_items'     => 'All feedback',
      'edit_item'     => 'Edit feedback',
      'not_found'     => 'No feedback yet.',
    ],
    'public'          => false,
    'show_ui'         => true,
    'show_in_menu'    => true,
    'show_in_rest'    => false,
    'menu_icon'       => 'dashicons-format-chat',
    'menu_position'   => 26,
    'supports'        => ['title', 'editor'],
    'capability_type' => 'post',
    'has_archive'     => false,
    'rewrite'         => false,
  ]);
});

/* ---------- helpers ---------- */
function pf_fb_len($s)     { return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s); }
function pf_fb_cut($s, $n) { return function_exists('mb_substr') ? mb_substr($s, 0, $n, 'UTF-8') : substr($s, 0, $n); }
function pf_fb_ip()        { return isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0'; }

/* ---------- read: newest 200 ---------- */
if (!function_exists('pf_get_feedback')) {
  function pf_get_feedback($limit = 200) {
    $q = new WP_Query([
      'post_type'      => 'pf_feedback',
      'post_status'    => 'publish',
      'posts_per_page' => (int) $limit,
      'orderby'        => 'date',
      'order'          => 'DESC',
      'no_found_rows'  => true,
    ]);
    $out = [];
    foreach ($q->posts as $p) {
      $name = (string) get_post_meta($p->ID, '_pf_name', true);
      if ($name === '') { $name = $p->post_title !== '' ? $p->post_title : 'Anonymous'; }
      $out[] = [
        'id'   => (int) $p->ID,
        'name' => html_entity_decode(wp_strip_all_tags($name), ENT_QUOTES, 'UTF-8'),
        'text' => html_entity_decode(wp_strip_all_tags($p->post_content), ENT_QUOTES, 'UTF-8'),
        't'    => (int) get_post_time('U', true, $p),
      ];
    }
    return array_reverse($out);
  }
}

/* ---------- AJAX: list ---------- */
function pf_feedback_list_ajax() {
  nocache_headers();
  wp_send_json_success(['items' => pf_get_feedback(200)]);
}
add_action('wp_ajax_pf_feedback_list',        'pf_feedback_list_ajax');
add_action('wp_ajax_nopriv_pf_feedback_list', 'pf_feedback_list_ajax');

/* ---------- AJAX: submit ---------- */
function pf_feedback_submit_ajax() {
  nocache_headers();

  if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    wp_send_json_error(['msg' => 'Invalid request.'], 405);
  }

  // honeypot
  if (!empty($_POST['website'])) {
    wp_send_json_success(['msg' => 'Thank you!', 'item' => null]);
  }

  // too fast = bot
  $elapsed = isset($_POST['elapsed']) ? (int) $_POST['elapsed'] : 0;
  if ($elapsed < 2500) {
    wp_send_json_error(['msg' => 'Please take a moment to write your message, then send it again.']);
  }

  $name = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
  $name = trim(pf_fb_cut($name, 40));
  if ($name === '') { $name = 'Anonymous'; }

  $msg = sanitize_textarea_field(wp_unslash($_POST['message'] ?? ''));
  $msg = trim(preg_replace('/\s+/u', ' ', $msg));

  if (pf_fb_len($msg) < 3) {
    wp_send_json_error(['msg' => 'Your message is too short.']);
  }
  if (pf_fb_len($msg) > PF_FEEDBACK_MAX_CHARS) {
    $msg = pf_fb_cut($msg, PF_FEEDBACK_MAX_CHARS);
  }
  if (preg_match('#(https?://|www\.)#i', $msg . ' ' . $name)) {
    wp_send_json_error(['msg' => 'Please do not include links.']);
  }

  // rate limit: 1 / 30 seconds, 5 / hour
  $key = 'pf_fb_' . md5(pf_fb_ip() . wp_salt());
  if (get_transient($key . '_t')) {
    wp_send_json_error(['msg' => 'Please wait a few seconds before sending another message.']);
  }
  $hour = (int) get_transient($key . '_h');
  if ($hour >= 5) {
    wp_send_json_error(['msg' => 'You have sent several messages already. Please try again later.']);
  }

  $status = PF_FEEDBACK_AUTO_APPROVE ? 'publish' : 'pending';

  kses_remove_filters();
  $id = wp_insert_post([
    'post_type'    => 'pf_feedback',
    'post_status'  => $status,
    'post_title'   => $name,
    'post_content' => $msg,
  ], true);
  kses_init_filters();

  if (is_wp_error($id) || !$id) {
    wp_send_json_error(['msg' => 'Could not save your message. Please try again.']);
  }

  update_post_meta($id, '_pf_name', $name);
  update_post_meta($id, '_pf_ip', md5(pf_fb_ip() . wp_salt()));

  set_transient($key . '_t', 1, 30);
  set_transient($key . '_h', $hour + 1, HOUR_IN_SECONDS);

  if (PF_FEEDBACK_NOTIFY) {
    @wp_mail(get_option('admin_email'), 'New portfolio feedback', "From: $name\n\n$msg");
  }

  if ($status === 'publish') {
    wp_send_json_success([
      'msg'  => 'Thank you! Your message is now live.',
      'item' => ['id' => (int) $id, 'name' => $name, 'text' => $msg, 't' => time()],
    ]);
  }
  wp_send_json_success(['msg' => 'Thank you! Your message will appear after it is approved.', 'item' => null]);
}
add_action('wp_ajax_pf_feedback_submit',        'pf_feedback_submit_ajax');
add_action('wp_ajax_nopriv_pf_feedback_submit', 'pf_feedback_submit_ajax');

/* ---------- admin list columns ---------- */
add_filter('manage_pf_feedback_posts_columns', function ($cols) {
  return [
    'cb'         => $cols['cb'] ?? '',
    'title'      => 'Name',
    'pf_message' => 'Message',
    'date'       => 'Date',
  ];
});
add_action('manage_pf_feedback_posts_custom_column', function ($col, $post_id) {
  if ($col === 'pf_message') {
    echo esc_html(wp_trim_words(wp_strip_all_tags(get_post_field('post_content', $post_id)), 30));
  }
}, 10, 2);
