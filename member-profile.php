<?php
/**
 * Member profile page (included by front-page.php when the URL has ?member=slug)
 * Executive Editorial & Modern Dossier Layout
 */
if (!isset($team_members) || !is_array($team_members)) {
  require_once get_template_directory() . '/team-data.php';
  require_once get_template_directory() . '/role-data.php';
  $team_members = occ_team_with_roles();
}

$mp_slug = isset($_GET['member']) && is_string($_GET['member']) ? sanitize_key(wp_unslash($_GET['member'])) : '';
if (!isset($team_members[$mp_slug])) { return; }

$m  = $team_members[$mp_slug];
$rm = occ_role_meta($m['role'] ?? '');

/* ---------- small helpers ---------- */
$mp_pick = function ($arr, array $keys) {
  foreach ($keys as $k) { if (!empty($arr[$k]) && is_string($arr[$k])) { return trim($arr[$k]); } }
  return '';
};
$mp_svg = function ($path, $fill = false) {
  return $fill
    ? '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">' . $path . '</svg>'
    : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
};
$i_arrow = $mp_svg('<path d="M5 12h14M13 6l6 6-6 6"/>');
$i_left  = $mp_svg('<path d="M19 12H5M11 6l-6 6 6 6"/>');
$i_mail  = $mp_svg('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>');
$i_phone = $mp_svg('<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>');
$i_pin   = $mp_svg('<path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>');
$i_copy  = $mp_svg('<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/>');
$i_down  = $mp_svg('<path d="M12 4v11M7 11l5 5 5-5M5 20h14"/>');
$i_user  = $mp_svg('<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>');
$i_cap   = $mp_svg('<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-4.5"/>');
$i_bolt  = $mp_svg('<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>');
$i_share = $mp_svg('<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.2 10.8l7.6-3.6M8.2 13.2l7.6 3.6"/>');
$i_ext   = $mp_svg('<path d="M7 17 17 7M8 7h9v9"/>');
$i_route = $mp_svg('<circle cx="6" cy="19" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/><circle cx="18" cy="5" r="3"/>');

$mp_socials = [
  'facebook'  => ['Facebook',  $mp_svg('<path d="M22 12a10 10 0 1 0-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.77-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0 0 22 12z"/>', true)],
  'twitter'   => ['Twitter',   $mp_svg('<path d="M22.46 6c-.77.35-1.6.58-2.46.69a4.3 4.3 0 0 0 1.88-2.37 8.6 8.6 0 0 1-2.72 1.04 4.28 4.28 0 0 0-7.29 3.9A12.15 12.15 0 0 1 3.07 4.8a4.28 4.28 0 0 0 1.33 5.71 4.27 4.27 0 0 1-1.94-.54v.05a4.28 4.28 0 0 0 3.43 4.2 4.3 4.3 0 0 1-1.93.07 4.28 4.28 0 0 0 4 2.97A8.6 8.6 0 0 1 2 19.54a12.1 12.1 0 0 0 6.56 1.92c7.88 0 12.2-6.53 12.2-12.2l-.01-.56A8.7 8.7 0 0 0 22.46 6z"/>', true)],
  'instagram' => ['Instagram', $mp_svg('<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>')],
  'tiktok'    => ['TikTok',    $mp_svg('<path d="M16.6 5.82A4.28 4.28 0 0 1 15.54 3h-3.09v12.4a2.59 2.59 0 0 1-2.59 2.5 2.6 2.6 0 0 1-2.6-2.6 2.6 2.6 0 0 1 2.6-2.6c.27 0 .53.04.77.12V9.66a5.7 5.7 0 0 0-.77-.05A5.69 5.69 0 0 0 4.17 15.3a5.69 5.69 0 0 0 5.69 5.69 5.69 5.69 0 0 0 5.69-5.69V9.01a7.35 7.35 0 0 0 4.29 1.37V7.3a4.3 4.3 0 0 1-3.24-1.48z"/>', true)],
];

/* ---------- member data ---------- */
$name  = (string) ($m['name'] ?? '');
$parts = preg_split('/\s+/', trim($name));
$last  = count($parts) > 1 ? array_pop($parts) : '';
$first = implode(' ', $parts);
if ($last === '') { $last = $first; $first = ''; }

$role_label = (string) ($rm['label'] ?? ($m['role'] ?? ''));
$about = $mp_pick($m, ['about', 'bio', 'summary', 'description', 'intro']);
if ($about === '') { $about = $name . ' is the ' . $role_label . ' of our capstone team.'; }

$about_short = wp_trim_words($about, 28, '&hellip;');
$about_cut   = (wp_strip_all_tags($about_short) !== $about);

$email = $mp_pick($m, ['email']);

$mail = null;
if ($email !== '' && is_email($email)) {
  $mp_subj = rawurlencode('Hello ' . $name);
  $mp_body = rawurlencode('Hi ' . $name . ",\r\n\r\n");
  $mail = [
    'gmail'  => 'https://mail.google.com/mail/?view=cm&fs=1&to=' . rawurlencode($email) . '&su=' . $mp_subj . '&body=' . $mp_body,
    'mailto' => 'mailto:' . $email . '?subject=' . $mp_subj . '&body=' . $mp_body,
  ];
}

$phone = $mp_pick($m, ['phone', 'contact', 'mobile', 'number', 'tel']);
$addr  = $mp_pick($m, ['address']);
$phone_ok = $phone !== '' && strlen(preg_replace('/\D/', '', $phone)) >= 10 && stripos($phone, 'x') === false;

$skills = array_values(array_filter((array) ($m['skills'] ?? [])));
$edu    = array_values(array_filter((array) ($m['education'] ?? []), 'is_array'));
$edu_get = function ($e, $i, array $names) {
  if (isset($e[$i]) && is_string($e[$i])) { return $e[$i]; }
  foreach ($names as $n) { if (!empty($e[$n]) && is_string($e[$n])) { return $e[$n]; } }
  return '';
};

$role_desc = '';
foreach (['desc', 'description', 'summary', 'about', 'text'] as $k) { if (!empty($rm[$k]) && is_string($rm[$k])) { $role_desc = $rm[$k]; break; } }
$role_tasks = [];
foreach (['tasks', 'duties', 'responsibilities', 'resp', 'works', 'items'] as $k) { if (!empty($rm[$k]) && is_array($rm[$k])) { $role_tasks = array_values(array_filter($rm[$k], 'is_string')); break; } }
$role_icon   = !empty($rm['icon']) && is_string($rm['icon']) ? $mp_svg($rm['icon']) : $i_bolt;
$profile_url = add_query_arg('member', $mp_slug, home_url('/'));

/* ---------- journey / milestones ("mga gi-agian") ---------- */
$raw_journey = [];
foreach (['journey', 'experience', 'milestones', 'history'] as $jk) {
  if (!empty($m[$jk]) && is_array($m[$jk])) {
    $raw_journey = array_values(array_filter($m[$jk], 'is_array'));
    break;
  }
}
$journey = [];
foreach ($raw_journey as $item) {
  $j_period = $edu_get($item, 0, ['period', 'year', 'years', 'date', 'phase']);
  $j_title  = $edu_get($item, 1, ['title', 'heading', 'role', 'stage']);
  $j_desc   = $edu_get($item, 2, ['desc', 'description', 'summary', 'detail', 'text']);
  $j_tag    = $edu_get($item, 3, ['tag', 'badge', 'highlight', 'outcome']);
  if ($j_title !== '' || $j_desc !== '') {
    $journey[] = [$j_period, $j_title, $j_desc, $j_tag];
  }
}
if (!$journey) {
  $top_skills = $skills ? implode(', ', array_slice($skills, 0, 3)) : 'core IT fundamentals';
  $journey = [
    ['Phase 01 · Foundation', 'Programming & Logic Basics', 'Built a strong academic foundation in computing fundamentals, problem-solving, and structured programming at Opol Community College.', 'Core Fundamentals'],
    ['Phase 02 · Specialization', 'Hands-On Technical Growth', 'Applied classroom concepts into working prototypes and collaborative lab projects using ' . $top_skills . '.', 'Skill Building'],
    ['Phase 03 · Capstone Build', $role_label ?: 'System Development', 'Stepped into the ' . ($role_label ?: 'capstone') . ' role—translating stakeholder requirements into real system modules and workflows.', 'Team Execution'],
    ['Phase 04 · Defense & Launch', 'Testing, Evaluation & Deployment', 'Conducted system QA, resolved edge-case bugs, finalized technical documentation, and defended the system before the panel.', 'Production Ready'],
  ];
}

$mp_links = [];
foreach ($mp_socials as $key => $soc) {
  $url = $mp_pick($m, [$key]);
  if ($url === '' && !empty($m['social'][$key]) && is_string($m['social'][$key])) { $url = trim($m['social'][$key]); }
  if ($url === '') { continue; }
  if (!preg_match('#^https?://#i', $url)) { $url = 'https://' . ltrim($url, '/'); }
  $mp_links[$key] = [$soc[0], $soc[1], $url];
}

$resume_url = '';
if (!empty($m['resume']) && is_string($m['resume'])) {
  $rf = basename($m['resume']);
  if ($rf !== '' && file_exists(get_template_directory() . '/resume/' . $rf)) {
    $resume_url = get_template_directory_uri() . '/resume/' . rawurlencode($rf);
  }
}

$slugs = array_keys($team_members);
$total = count($slugs);
$idx   = (int) array_search($mp_slug, $slugs, true);
$prev_slug = $slugs[($idx - 1 + $total) % $total];
$next_slug = $slugs[($idx + 1) % $total];
$member_url = function ($s) { return esc_url(add_query_arg('member', $s, home_url('/'))); };

$mp_stats = [];
if ($skills)     { $mp_stats[] = ['Core Skills',    count($skills)]; }
if ($edu)        { $mp_stats[] = ['Credentials',    count($edu)]; }
if ($role_tasks) { $mp_stats[] = ['Key Duties',     count($role_tasks)]; }

$has_contact = ($email || $phone || $addr);
?>

<main id="main">
<section class="mp" id="mp" aria-label="<?php echo esc_attr($name); ?> profile">

  <span class="mp-deco mp-d1" aria-hidden="true"></span>

  <div class="wrap">

    <a class="mp-back" href="<?php echo esc_url(home_url('/#team')); ?>" data-mp="up">
      <?php echo $i_left; ?> <span>Back to team</span>
    </a>

    <!-- ===== 1. HERO ===== -->
    <div class="mp-hero">

      <div class="mp-visual" data-mp="left" data-mp-tilt>
        <span class="mp-frame-bg" aria-hidden="true"></span>
        <div class="mp-photo">
          <img src="<?php echo esc_url(panto_img($m['image'])); ?>" alt="<?php echo esc_attr($name); ?>" decoding="async">
        </div>
      </div>

      <div class="mp-intro">
        <p class="mp-kicker" data-mp="right">Team Member Dossier</p>
        <h1 class="mp-name" data-mp="right">
          <?php if ($first !== '') : ?><span class="mp-first"><?php echo esc_html($first); ?></span> <?php endif; ?><span class="mp-last"><?php echo esc_html($last); ?></span>
        </h1>
        <div class="mp-role-row" data-mp="right">
          <p class="mp-role"><span></span><?php echo esc_html($role_label); ?></p>
        </div>

        <p class="mp-lead" data-mp="right">
          <?php echo wp_kses_post($about_short); ?>
          <?php if ($about_cut) : ?><a class="mp-more" href="#mp-about">Read full bio</a><?php endif; ?>
        </p>

        <div class="mp-cta" data-mp="up">
          <?php if ($mail) : ?>
            <a class="mp-btn mp-primary" href="<?php echo esc_attr($mail['gmail']); ?>"
               target="_blank" rel="noopener noreferrer"
               data-mailto="<?php echo esc_attr($mail['mailto']); ?>"
               aria-label="Email <?php echo esc_attr($name); ?> (opens Gmail)">Send email <?php echo $i_arrow; ?></a>
          <?php endif; ?>
          <?php if ($resume_url) : ?>
            <a class="mp-btn mp-outline" href="<?php echo esc_url($resume_url); ?>" target="_blank" rel="noopener" download>Download CV <?php echo $i_down; ?></a>
          <?php endif; ?>
          <button type="button" class="mp-btn mp-ghost" data-mp-copy="<?php echo esc_attr($profile_url); ?>"><?php echo $i_share; ?><span>Share profile</span></button>
        </div>

        <?php if ($mp_stats) : ?>
          <div class="mp-stats" data-mp="up">
            <?php foreach ($mp_stats as $st) : ?>
              <div><b data-count="<?php echo (int) $st[1]; ?>"><?php echo (int) $st[1]; ?></b><span><?php echo esc_html($st[0]); ?></span></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- ===== CLEAN EDITORIAL DIVIDER ===== -->
    <div class="mp-divider" aria-hidden="true">
      <span>PROFILE OVERVIEW &amp; CREDENTIALS</span>
    </div>

    <!-- ===== 2. LOWER DOSSIER LAYOUT ===== -->
    <div class="mp-layout<?php echo ($has_contact || $mp_links) ? '' : ' no-side'; ?>">

      <!-- MAIN COLUMN (LEFT) -->
      <div class="mp-col">

        <!-- 01 / ABOUT ME -->
        <article class="mp-card mp-about" id="mp-about" data-mp="up">
          <div class="mp-card-top">
            <span class="mp-sec-num">01 / OVERVIEW</span>
            <span class="mp-ico"><?php echo $i_user; ?></span>
          </div>
          <h2 class="mp-card-title">About <?php echo esc_html($first ?: $last); ?></h2>
          <p class="mp-text"><?php echo esc_html($about); ?></p>
        </article>

        <!-- 02 / CAPSTONE ROLE & DELIVERABLES -->
        <?php if ($role_tasks || $role_desc) : ?>
        <article class="mp-card mp-roleblk" data-mp="up">
          <div class="mp-card-top">
            <span class="mp-sec-num">02 / CAPSTONE CONTRIBUTION</span>
            <span class="mp-ico"><?php echo $role_icon; ?></span>
          </div>
          <h2 class="mp-card-title">Role &mdash; <?php echo esc_html($role_label); ?></h2>
          <?php if ($role_desc) : ?><p class="mp-text"><?php echo esc_html($role_desc); ?></p><?php endif; ?>

          <?php if ($role_tasks) : ?>
            <ul class="mp-tasks" data-mp-stagger>
              <?php foreach ($role_tasks as $ti => $t) : ?>
                <li>
                  <span class="mp-task-num"><?php echo str_pad($ti + 1, 2, '0', STR_PAD_LEFT); ?></span>
                  <span class="mp-task-txt"><?php echo esc_html($t); ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </article>
        <?php endif; ?>

        <!-- 03 & 04 / EDUCATION & TECHNICAL SKILLS -->
        <?php if ($edu || $skills) : ?>
        <div class="mp-duo<?php echo ($edu && $skills) ? '' : ' one'; ?>">

          <?php if ($edu) : ?>
          <article class="mp-card mp-edu" data-mp="up">
            <div class="mp-card-top">
              <span class="mp-sec-num">03 / BACKGROUND</span>
              <span class="mp-ico"><?php echo $i_cap; ?></span>
            </div>
            <h2 class="mp-card-title">Education</h2>
            <ol class="mp-tl" data-mp-stagger>
              <?php foreach ($edu as $e) :
                $e0 = $edu_get($e, 0, ['school', 'name', 'title', 'level']);
                $e1 = $edu_get($e, 1, ['course', 'degree', 'program', 'detail']);
                $e2 = $edu_get($e, 2, ['year', 'years', 'date', 'period']); ?>
                <li>
                  <?php if ($e2 !== '') : ?><small class="mp-tl-year"><?php echo esc_html($e2); ?></small><?php endif; ?>
                  <b class="mp-tl-school"><?php echo esc_html($e0); ?></b>
                  <?php if ($e1 !== '') : ?><span class="mp-tl-deg"><?php echo esc_html($e1); ?></span><?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ol>
          </article>
          <?php endif; ?>

          <?php if ($skills) : ?>
          <article class="mp-card mp-skills" data-mp="up">
            <div class="mp-card-top">
              <span class="mp-sec-num">04 / CAPABILITIES</span>
              <span class="mp-ico"><?php echo $i_bolt; ?></span>
            </div>
            <h2 class="mp-card-title">Technical Stack &amp; Skills</h2>
            <p class="mp-card-sub">Tools, languages, and core competencies applied in development.</p>
            <ul class="mp-pills" data-mp-stagger>
              <?php foreach ($skills as $s) : ?>
                <li><i aria-hidden="true"></i><span><?php echo esc_html($s); ?></span></li>
              <?php endforeach; ?>
            </ul>
          </article>
          <?php endif; ?>

        </div>
        <?php endif; ?>

      </div>

      <!-- EXECUTIVE DARK SIDEBAR (RIGHT) -->
      <?php if ($has_contact || $mp_links) : ?>
      <aside class="mp-side" aria-label="Contact & Socials">

        <div class="mp-dark-card" data-mp="right">
          <div class="mp-status">
            <span class="mp-status-dot"></span>
            <span>Capstone Team Member</span>
          </div>

          <?php if ($has_contact) : ?>
          <div class="mp-dark-sec">
            <h2 class="mp-dark-h">Direct Contact</h2>
            <ul class="mp-clist">
              <?php if ($email) : ?>
                <li>
                  <span class="mp-ci"><?php echo $i_mail; ?></span>
                  <span class="mp-cv">
                    <small>Email</small>
                    <?php if ($mail) : ?>
                      <a href="<?php echo esc_attr($mail['gmail']); ?>" target="_blank" rel="noopener noreferrer"
                         data-mailto="<?php echo esc_attr($mail['mailto']); ?>"><?php echo esc_html($email); ?></a>
                    <?php else : ?>
                      <em><?php echo esc_html($email); ?></em>
                    <?php endif; ?>
                  </span>
                  <button type="button" class="mp-mini-copy" data-mp-copy="<?php echo esc_attr($email); ?>" title="Copy email" aria-label="Copy email">
                    <?php echo $i_copy; ?><span>Copy</span>
                  </button>
                </li>
              <?php endif; ?>

              <?php if ($phone) : ?>
                <li>
                  <span class="mp-ci"><?php echo $i_phone; ?></span>
                  <span class="mp-cv">
                    <small>Phone</small>
                    <?php if ($phone_ok) : ?><a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $phone)); ?>"><?php echo esc_html($phone); ?></a>
                    <?php else : ?><em><?php echo esc_html($phone); ?></em><?php endif; ?>
                  </span>
                </li>
              <?php endif; ?>

              <?php if ($addr) : ?>
                <li>
                  <span class="mp-ci"><?php echo $i_pin; ?></span>
                  <span class="mp-cv">
                    <small>Location</small>
                    <em><?php echo esc_html($addr); ?></em>
                  </span>
                </li>
              <?php endif; ?>
            </ul>
          </div>
          <?php endif; ?>

          <?php if ($mp_links) : ?>
          <div class="mp-dark-sec mp-dark-soc">
            <h2 class="mp-dark-h">Connect Online</h2>
            <ul class="mp-social" aria-label="<?php echo esc_attr($name); ?> on social media">
              <?php foreach ($mp_links as $l) : ?>
                <li>
                  <a href="<?php echo esc_url($l[2]); ?>" target="_blank" rel="noopener noreferrer"
                     aria-label="<?php echo esc_attr($name . ' on ' . $l[0]); ?>">
                    <span class="mp-soc-left"><?php echo $l[1]; ?><span><?php echo esc_html($l[0]); ?></span></span>
                    <span class="mp-soc-ext"><?php echo $i_ext; ?></span>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
          <?php endif; ?>
        </div>

      </aside>
      <?php endif; ?>

    </div>

    <!-- ===== 3. JOURNEY & MILESTONES (MGA GI-AGIAN) ===== -->
    <?php if ($journey) : ?>
    <section class="mp-journey-sec" aria-label="Journey and milestones" data-mp="up">
      <div class="mp-j-head">
        <div>
          <span class="mp-sec-num">05 / JOURNEY &amp; EXPERIENCE</span>
          <h2 class="mp-j-title">Milestones &amp; Path Taken</h2>
        </div>
        <p class="mp-j-lead">Key stages, hands-on experiences, and breakthroughs throughout my academic and system development journey.</p>
      </div>

      <div class="mp-j-track" data-mp-stagger>
        <?php foreach ($journey as $ji => $j) : ?>
          <article class="mp-j-step">
            <div class="mp-j-top">
              <span class="mp-j-node"><?php echo str_pad($ji + 1, 2, '0', STR_PAD_LEFT); ?></span>
              <?php if ($j[0] !== '') : ?><span class="mp-j-period"><?php echo esc_html($j[0]); ?></span><?php endif; ?>
            </div>
            <div class="mp-j-card">
              <?php if ($j[1] !== '') : ?><h3 class="mp-j-h3"><?php echo esc_html($j[1]); ?></h3><?php endif; ?>
              <?php if ($j[2] !== '') : ?><p class="mp-j-desc"><?php echo esc_html($j[2]); ?></p><?php endif; ?>
              <?php if ($j[3] !== '') : ?>
                <div class="mp-j-foot">
                  <span class="mp-j-tag"><?php echo $i_route; ?><span><?php echo esc_html($j[3]); ?></span></span>
                </div>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <!-- ===== 4. PREVIOUS / NEXT MEMBER ===== -->
    <?php if ($total > 1) :
      $pm = $team_members[$prev_slug];
      $nm = $team_members[$next_slug];
      $pm_role = occ_role_meta($pm['role'] ?? '')['label'] ?? ($pm['role'] ?? '');
      $nm_role = occ_role_meta($nm['role'] ?? '')['label'] ?? ($nm['role'] ?? '');
    ?>
      <nav class="mp-pager" aria-label="More team members">
        <a class="mp-pg" rel="prev" href="<?php echo $member_url($prev_slug); ?>" data-mp="left">
          <span class="mp-pg-icon"><?php echo $i_left; ?></span>
          <span class="mp-pg-av"><img src="<?php echo esc_url(panto_img($pm['image'])); ?>" alt="" loading="lazy" decoding="async"></span>
          <span class="mp-pg-t">
            <small>Previous Member</small>
            <b><?php echo esc_html($pm['name']); ?></b>
            <em><?php echo esc_html($pm_role); ?></em>
          </span>
        </a>
        <a class="mp-pg mp-pg-next" rel="next" href="<?php echo $member_url($next_slug); ?>" data-mp="right">
          <span class="mp-pg-t">
            <small>Next Member</small>
            <b><?php echo esc_html($nm['name']); ?></b>
            <em><?php echo esc_html($nm_role); ?></em>
          </span>
          <span class="mp-pg-av"><img src="<?php echo esc_url(panto_img($nm['image'])); ?>" alt="" loading="lazy" decoding="async"></span>
          <span class="mp-pg-icon"><?php echo $i_arrow; ?></span>
        </a>
      </nav>
    <?php endif; ?>

  </div>

  <style>
  /* ===== EXECUTIVE PROFILE SYSTEM ===== */
  body main section.mp#mp {
    --mp-accent: #1d4ed8;
    --mp-accent-hover: #1e40af;
    --mp-accent-soft: #eff6ff;
    --mp-accent-border: #bfdbfe;
    --mp-ink: #0f172a;
    --mp-soft: #475569;
    --mp-muted: #64748b;
    --mp-bg: #f8fafc;
    --mp-surface: #ffffff;
    --mp-line: #e2e8f0;
    --mp-shadow: 0 1px 2px rgba(15, 23, 42, .03), 0 10px 28px -8px rgba(15, 23, 42, .06);
    --mp-shadow-lg: 0 20px 44px -12px rgba(15, 23, 42, .12);

    position: relative;
    overflow: clip;
    padding: clamp(104px, 12vw, 136px) 0 clamp(76px, 9vw, 116px) !important;
    border: 0 !important;
    background:
      radial-gradient(ellipse 75% 40% at 50% 0%, #ffffff 0%, transparent 75%),
      linear-gradient(180deg, #f1f5f9 0%, #f8fafc 40%, #f1f5f9 100%) !important;
  }

  body main #mp .mp-deco { position: absolute; z-index: 0; display: block; pointer-events: none; user-select: none; }
  body main #mp .mp-d1 {
    top: 88px; right: clamp(12px, 5vw, 72px); width: 260px; height: 180px;
    background-image: radial-gradient(rgba(29, 78, 216, .2) 1.5px, transparent 1.5px);
    background-size: 20px 20px;
    -webkit-mask-image: radial-gradient(circle at top right, #000, transparent 75%);
    mask-image: radial-gradient(circle at top right, #000, transparent 75%);
  }

  /* back button */
  body main #mp .mp-back {
    display: inline-flex; align-items: center; gap: 8px;
    margin-bottom: clamp(28px, 3.5vw, 40px);
    padding: 8px 16px; border-radius: 10px;
    background: var(--mp-surface); border: 1px solid var(--mp-line);
    box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
    font-family: var(--sans); font-size: .82rem; font-weight: 600;
    color: var(--mp-soft) !important;
    transition: all .2s ease;
  }
  body main #mp .mp-back svg { width: 15px; height: 15px; transition: transform .2s ease; }
  body main #mp .mp-back:hover {
    color: var(--mp-ink) !important; border-color: #cbd5e1; background: #ffffff;
    box-shadow: 0 4px 12px rgba(15, 23, 42, .06);
  }
  body main #mp .mp-back:hover svg { transform: translateX(-3px); }

  /* ---------- 1. HERO ---------- */
  body main #mp .mp-hero {
    display: grid;
    grid-template-columns: minmax(0, .82fr) minmax(0, 1.18fr);
    gap: clamp(32px, 5.5vw, 76px);
    align-items: center;
  }

  body main #mp .mp-visual {
    position: relative; width: 100%; max-width: 380px; margin-inline: auto; aspect-ratio: 1 / 1.04;
  }
  body main #mp .mp-frame-bg {
    position: absolute; inset: 14px -14px -14px 14px;
    border-radius: 24px;
    background: linear-gradient(135deg, var(--mp-accent-soft) 0%, #e2e8f0 100%);
    border: 1px solid var(--mp-line);
  }
  body main #mp .mp-photo {
    position: relative; width: 100%; height: 100%;
    padding: 10px; border-radius: 24px;
    background: var(--mp-surface); border: 1px solid var(--mp-line);
    box-shadow: var(--mp-shadow-lg);
    overflow: hidden;
  }
  body main #mp .mp-photo img {
    width: 100%; height: 100%; border-radius: 16px;
    object-fit: cover; object-position: center top;
    transition: transform .8s var(--ease);
  }
  body main #mp .mp-visual:hover .mp-photo img { transform: scale(1.04); }

  body main #mp .mp-kicker {
    display: inline-flex; align-items: center; gap: 10px; margin: 0 0 12px;
    font-family: var(--sans); font-size: .74rem; font-weight: 700;
    letter-spacing: .14em; text-transform: uppercase;
    color: var(--mp-accent) !important;
  }
  body main #mp .mp-kicker::before { content: ""; width: 22px; height: 2px; background: var(--mp-accent); border-radius: 2px; }

  body main #mp .mp-name {
    margin: 0 0 14px !important;
    font-family: var(--sans) !important;
    font-size: clamp(2.1rem, 4.4vw, 3.5rem) !important;
    line-height: 1.06 !important; font-weight: 800 !important;
    letter-spacing: -.03em !important;
    overflow-wrap: anywhere;
  }
  body main #mp .mp-name::before, body main #mp .mp-name::after { content: none !important; }
  body main #mp .mp-first { color: var(--mp-ink) !important; }
  body main #mp .mp-last  { color: var(--mp-accent) !important; }

  body main #mp .mp-role-row { margin-bottom: 18px; }
  body main #mp .mp-role {
    display: inline-flex; align-items: center; gap: 9px; margin: 0;
    padding: 6px 14px; border-radius: 999px;
    background: var(--mp-accent-soft); border: 1px solid var(--mp-accent-border);
    font-family: var(--sans); font-size: .8rem; font-weight: 700; letter-spacing: .02em;
    color: var(--mp-accent) !important;
  }
  body main #mp .mp-role span {
    width: 7px; height: 7px; border-radius: 50%;
    background: var(--mp-accent);
    animation: mpPulse 2.4s ease-in-out infinite;
  }
  @keyframes mpPulse {
    0%, 100% { box-shadow: 0 0 0 0 rgba(29, 78, 216, .45); }
    50% { box-shadow: 0 0 0 6px rgba(29, 78, 216, 0); }
  }

  body main #mp .mp-lead {
    margin: 0 0 26px; max-width: 56ch;
    font-family: var(--sans); font-size: 1.02rem; line-height: 1.75;
    color: var(--mp-soft) !important;
  }
  body main #mp .mp-more {
    margin-left: 6px; font-weight: 600;
    color: var(--mp-accent) !important;
    text-decoration: underline; text-underline-offset: 3px;
  }

  /* hero buttons */
  body main #mp .mp-cta { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 28px; }
  body main #mp .mp-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 9px;
    padding: 12px 22px; border-radius: 10px; cursor: pointer; border: 1px solid transparent;
    font-family: var(--sans); font-size: .82rem; font-weight: 600; letter-spacing: .01em;
    transition: all .2s ease;
  }
  body main #mp .mp-btn svg { width: 16px; height: 16px; flex: none; transition: transform .2s ease; }

  body main #mp .mp-primary {
    color: #ffffff !important; background: var(--mp-accent);
    box-shadow: 0 4px 14px rgba(29, 78, 216, .25);
  }
  body main #mp .mp-primary:hover {
    background: var(--mp-accent-hover); transform: translateY(-1px);
    box-shadow: 0 8px 20px rgba(29, 78, 216, .32);
  }
  body main #mp .mp-primary:hover svg { transform: translateX(3px); }

  body main #mp .mp-outline {
    color: var(--mp-ink) !important; background: var(--mp-surface); border-color: #cbd5e1;
  }
  body main #mp .mp-outline:hover {
    background: var(--mp-ink); color: #ffffff !important; border-color: var(--mp-ink); transform: translateY(-1px);
  }

  body main #mp .mp-ghost {
    color: var(--mp-ink) !important; background: var(--mp-surface); border-color: var(--mp-line);
    box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
  }
  body main #mp .mp-ghost:hover {
    border-color: var(--mp-accent); color: var(--mp-accent) !important; background: var(--mp-accent-soft);
  }
  body main #mp .mp-ghost.done {
    background: #059669; border-color: #059669; color: #ffffff !important;
  }

  /* quick stats */
  body main #mp .mp-stats {
    display: flex; flex-wrap: wrap; gap: 0;
    padding-top: 22px; border-top: 1px solid var(--mp-line);
  }
  body main #mp .mp-stats div {
    display: flex; flex-direction: column;
    padding-right: 28px; margin-right: 28px;
    border-right: 1px solid var(--mp-line);
  }
  body main #mp .mp-stats div:last-child { border-right: 0; margin-right: 0; padding-right: 0; }
  body main #mp .mp-stats b {
    font-family: var(--sans); font-size: 1.75rem; font-weight: 800; line-height: 1.1;
    font-variant-numeric: tabular-nums;
    color: var(--mp-ink) !important;
  }
  body main #mp .mp-stats span {
    margin-top: 3px; font-family: var(--sans); font-size: .78rem; font-weight: 600;
    color: var(--mp-muted) !important;
  }

  /* ---------- EDITORIAL DIVIDER ---------- */
  body main #mp .mp-divider {
    display: flex; align-items: center; gap: 18px;
    margin: clamp(44px, 6vw, 68px) 0 clamp(28px, 4vw, 40px);
  }
  body main #mp .mp-divider::before,
  body main #mp .mp-divider::after {
    content: ""; flex: 1; height: 1px; background: var(--mp-line);
  }
  body main #mp .mp-divider span {
    font-family: var(--sans); font-size: .72rem; font-weight: 700;
    letter-spacing: .16em; text-transform: uppercase;
    color: var(--mp-muted) !important; white-space: nowrap;
  }

  /* ---------- 2. LOWER DOSSIER LAYOUT ---------- */
  body main #mp .mp-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(300px, 360px);
    gap: 26px; align-items: start;
  }
  body main #mp .mp-layout.no-side { grid-template-columns: minmax(0, 1fr); }
  body main #mp .mp-col { display: grid; gap: 24px; min-width: 0; }
  body main #mp .mp-side { position: sticky; top: 92px; min-width: 0; }
  body main #mp .mp-duo { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; align-items: stretch; }
  body main #mp .mp-duo.one { grid-template-columns: minmax(0, 1fr); }

  /* light editorial cards */
  body main #mp .mp-card {
    position: relative;
    padding: clamp(24px, 3.2vw, 34px);
    border-radius: 20px;
    background: var(--mp-surface);
    border: 1px solid var(--mp-line);
    box-shadow: var(--mp-shadow);
    scroll-margin-top: 96px;
    transition: border-color .25s ease, box-shadow .25s ease;
  }
  body main #mp .mp-card:hover {
    border-color: #cbd5e1;
    box-shadow: var(--mp-shadow-lg);
  }

  body main #mp .mp-card-top {
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 14px;
  }
  body main #mp .mp-sec-num {
    font-family: var(--sans); font-size: .72rem; font-weight: 700;
    letter-spacing: .14em; text-transform: uppercase;
    color: var(--mp-accent) !important;
  }
  body main #mp .mp-ico {
    display: grid; place-items: center;
    width: 36px; height: 36px; border-radius: 10px;
    background: var(--mp-bg); border: 1px solid var(--mp-line);
    color: var(--mp-soft) !important;
  }
  body main #mp .mp-ico svg { width: 17px; height: 17px; }

  body main #mp .mp-card-title {
    margin: 0 0 14px !important;
    font-family: var(--sans) !important;
    font-size: 1.25rem !important; font-weight: 800 !important;
    letter-spacing: -.02em !important;
    color: var(--mp-ink) !important; -webkit-text-fill-color: var(--mp-ink) !important;
  }
  body main #mp .mp-card-title::before,
  body main #mp .mp-card-title::after { content: none !important; }

  body main #mp .mp-card-sub {
    margin: -6px 0 18px;
    font-family: var(--sans); font-size: .88rem; line-height: 1.5;
    color: var(--mp-muted) !important;
  }

  body main #mp .mp-text {
    margin: 0; max-width: 72ch;
    font-family: var(--sans); font-size: .98rem; line-height: 1.82;
    color: var(--mp-soft) !important; text-align: left;
  }

  /* 02 / Capstone deliverables grid */
  body main #mp .mp-roleblk .mp-text { margin-bottom: 20px; }
  body main #mp .mp-tasks {
    display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px; margin: 0; padding: 0; list-style: none;
  }
  body main #mp .mp-tasks li {
    display: flex; align-items: flex-start; gap: 12px;
    padding: 15px 16px; border-radius: 14px;
    background: var(--mp-bg); border: 1px solid var(--mp-line);
    border-left: 3px solid var(--mp-accent);
    transition: background .2s ease, transform .2s ease, border-color .2s ease;
  }
  body main #mp .mp-tasks li:hover {
    background: #ffffff; border-color: var(--mp-accent-border);
    border-left-color: var(--mp-accent); transform: translateY(-2px);
  }
  body main #mp .mp-task-num {
    flex: none;
    font-family: var(--sans); font-size: .74rem; font-weight: 800;
    font-variant-numeric: tabular-nums;
    padding: 3px 7px; border-radius: 6px;
    background: var(--mp-accent-soft); color: var(--mp-accent) !important;
  }
  body main #mp .mp-task-txt {
    font-family: var(--sans); font-size: .9rem; font-weight: 500;
    line-height: 1.5; color: var(--mp-ink) !important;
  }

  /* 03 / Education timeline */
  body main #mp .mp-tl {
    display: grid; gap: 22px; margin: 4px 0 0; padding: 0; list-style: none;
  }
  body main #mp .mp-tl li {
    position: relative; display: flex; flex-direction: column; gap: 4px;
    padding-left: 24px;
  }
  body main #mp .mp-tl li::before {
    content: ""; position: absolute; left: 0; top: 6px;
    width: 10px; height: 10px; border-radius: 50%;
    background: var(--mp-accent);
    box-shadow: 0 0 0 4px var(--mp-accent-soft);
  }
  body main #mp .mp-tl li::after {
    content: ""; position: absolute; left: 4px; top: 22px; bottom: -20px;
    width: 2px; background: var(--mp-line);
  }
  body main #mp .mp-tl li:last-child::after { display: none; }
  body main #mp .mp-tl-year {
    width: fit-content;
    font-family: var(--sans); font-size: .72rem; font-weight: 700;
    letter-spacing: .04em; color: var(--mp-accent) !important;
  }
  body main #mp .mp-tl-school {
    font-family: var(--sans); font-size: .98rem; font-weight: 700;
    color: var(--mp-ink) !important;
  }
  body main #mp .mp-tl-deg {
    font-family: var(--sans); font-size: .88rem; line-height: 1.45;
    color: var(--mp-soft) !important;
  }

  /* 04 / Technical Stack & Skills */
  body main #mp .mp-pills {
    display: flex; flex-wrap: wrap; gap: 9px; margin: 0; padding: 0; list-style: none;
  }
  body main #mp .mp-pills li {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 8px 14px; border-radius: 10px; cursor: default;
    font-family: var(--sans); font-size: .84rem; font-weight: 600;
    color: var(--mp-ink) !important;
    background: var(--mp-bg); border: 1px solid var(--mp-line);
    transition: all .2s ease;
  }
  body main #mp .mp-pills li i {
    width: 6px; height: 6px; border-radius: 50%;
    background: var(--mp-accent); opacity: .75;
  }
  body main #mp .mp-pills li:hover {
    background: var(--mp-accent-soft); border-color: var(--mp-accent-border);
    color: var(--mp-accent) !important; transform: translateY(-2px);
  }

  /* ---------- HIGH-CONTRAST DARK SIDEBAR ---------- */
  body main #mp .mp-dark-card {
    padding: clamp(24px, 3vw, 30px);
    border-radius: 22px;
    background:
      radial-gradient(circle at 100% 0%, rgba(29, 78, 216, .28) 0%, transparent 55%),
      #0f172a;
    border: 1px solid #1e293b;
    box-shadow: 0 24px 48px -12px rgba(15, 23, 42, .35);
    color: #f8fafc;
  }

  body main #mp .mp-status {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 5px 12px; border-radius: 999px;
    background: rgba(255, 255, 255, .07);
    border: 1px solid rgba(255, 255, 255, .1);
    font-family: var(--sans); font-size: .74rem; font-weight: 600;
    color: #cbd5e1 !important; margin-bottom: 22px;
  }
  body main #mp .mp-status-dot {
    width: 7px; height: 7px; border-radius: 50%;
    background: #34d399;
    box-shadow: 0 0 0 3px rgba(52, 211, 153, .2);
  }

  body main #mp .mp-dark-sec + .mp-dark-sec {
    margin-top: 24px; padding-top: 24px;
    border-top: 1px solid rgba(255, 255, 255, .1);
  }
  body main #mp .mp-dark-h {
    margin: 0 0 14px !important;
    font-family: var(--sans) !important;
    font-size: .76rem !important; font-weight: 700 !important;
    letter-spacing: .12em !important; text-transform: uppercase !important;
    color: #94a3b8 !important; -webkit-text-fill-color: #94a3b8 !important;
  }
  body main #mp .mp-dark-h::before,
  body main #mp .mp-dark-h::after { content: none !important; }

  body main #mp .mp-clist { display: grid; gap: 10px; margin: 0; padding: 0; list-style: none; }
  body main #mp .mp-clist li {
    display: flex; align-items: center; gap: 12px;
    padding: 11px 13px; border-radius: 13px;
    background: rgba(255, 255, 255, .04);
    border: 1px solid rgba(255, 255, 255, .08);
    transition: background .2s ease, border-color .2s ease;
  }
  body main #mp .mp-clist li:hover {
    background: rgba(255, 255, 255, .08);
    border-color: rgba(255, 255, 255, .16);
  }
  body main #mp .mp-ci {
    display: grid; place-items: center; flex: none;
    width: 34px; height: 34px; border-radius: 9px;
    background: rgba(59, 130, 246, .16);
    color: #60a5fa !important;
  }
  body main #mp .mp-ci svg { width: 16px; height: 16px; }
  body main #mp .mp-cv {
    display: flex; flex-direction: column; flex: 1; min-width: 0;
    font-family: var(--sans); font-size: .88rem; overflow-wrap: anywhere;
  }
  body main #mp .mp-cv small {
    font-size: .68rem; font-weight: 600; letter-spacing: .05em; text-transform: uppercase;
    color: #94a3b8 !important; margin-bottom: 1px;
  }
  body main #mp .mp-cv a,
  body main #mp .mp-cv em {
    font-style: normal; font-weight: 600;
    color: #f8fafc !important;
  }
  body main #mp .mp-cv a:hover { color: #93c5fd !important; }

  body main #mp .mp-mini-copy {
    flex: none; display: inline-flex; align-items: center; gap: 5px;
    padding: 6px 10px; border-radius: 8px; cursor: pointer;
    background: rgba(255, 255, 255, .08);
    border: 1px solid rgba(255, 255, 255, .12);
    font-family: var(--sans); font-size: .72rem; font-weight: 600;
    color: #e2e8f0 !important;
    transition: all .2s ease;
  }
  body main #mp .mp-mini-copy svg { width: 13px; height: 13px; }
  body main #mp .mp-mini-copy:hover {
    background: var(--mp-accent); border-color: var(--mp-accent); color: #ffffff !important;
  }
  body main #mp .mp-mini-copy.done {
    background: #059669; border-color: #059669; color: #ffffff !important;
  }

  body main #mp .mp-social {
    display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px; margin: 0; padding: 0; list-style: none;
  }
  body main #mp .mp-social li { padding: 0; background: none; border: 0; }
  body main #mp .mp-social a {
    display: flex; align-items: center; justify-content: space-between; gap: 8px;
    padding: 10px 12px; border-radius: 11px; cursor: pointer;
    background: rgba(255, 255, 255, .05);
    border: 1px solid rgba(255, 255, 255, .08);
    font-family: var(--sans); font-size: .84rem; font-weight: 600;
    color: #f1f5f9 !important;
    transition: all .2s ease;
  }
  body main #mp .mp-soc-left { display: inline-flex; align-items: center; gap: 8px; min-width: 0; }
  body main #mp .mp-soc-left span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  body main #mp .mp-social a svg { width: 16px; height: 16px; flex: none; color: #94a3b8; transition: color .2s ease; }
  body main #mp .mp-soc-ext svg { width: 13px; height: 13px; opacity: .5; transition: transform .2s ease, opacity .2s ease; }
  body main #mp .mp-social a:hover {
    background: var(--mp-accent); border-color: var(--mp-accent); color: #ffffff !important;
  }
  body main #mp .mp-social a:hover svg { color: #ffffff; }
  body main #mp .mp-social a:hover .mp-soc-ext svg { opacity: 1; transform: translate(2px, -2px); }

  /* ---------- 3. JOURNEY & MILESTONES (MGA GI-AGIAN) ---------- */
  body main #mp .mp-journey-sec {
    margin-top: clamp(32px, 4.5vw, 48px);
    padding: clamp(28px, 3.8vw, 42px);
    border-radius: 24px;
    background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
    border: 1px solid var(--mp-line);
    box-shadow: var(--mp-shadow);
  }
  body main #mp .mp-j-head {
    display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between;
    gap: 16px 32px;
    margin-bottom: clamp(26px, 3.5vw, 36px);
    padding-bottom: 20px;
    border-bottom: 1px solid var(--mp-line);
  }
  body main #mp .mp-j-title {
    margin: 6px 0 0 !important;
    font-family: var(--sans) !important;
    font-size: clamp(1.35rem, 2.4vw, 1.75rem) !important; font-weight: 800 !important;
    letter-spacing: -.02em !important;
    color: var(--mp-ink) !important; -webkit-text-fill-color: var(--mp-ink) !important;
  }
  body main #mp .mp-j-title::before,
  body main #mp .mp-j-title::after { content: none !important; }
  body main #mp .mp-j-lead {
    margin: 0; max-width: 46ch;
    font-family: var(--sans); font-size: .92rem; line-height: 1.6;
    color: var(--mp-soft) !important;
  }

  /* 4-column connected horizontal track */
  body main #mp .mp-j-track {
    position: relative;
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
  }
  body main #mp .mp-j-track::before {
    content: "";
    position: absolute;
    top: 17px; left: 20px; right: 20px;
    height: 2px;
    background: linear-gradient(90deg, var(--mp-accent) 0%, var(--mp-accent-border) 65%, var(--mp-line) 100%);
    z-index: 0;
  }

  body main #mp .mp-j-step {
    position: relative; z-index: 1;
    display: flex; flex-direction: column;
  }
  body main #mp .mp-j-top {
    display: flex; align-items: center; gap: 10px;
    margin-bottom: 16px;
  }
  body main #mp .mp-j-node {
    flex: none;
    width: 34px; height: 34px; border-radius: 50%;
    display: grid; place-items: center;
    font-family: var(--sans); font-size: .76rem; font-weight: 800;
    font-variant-numeric: tabular-nums;
    background: var(--mp-accent); color: #ffffff !important;
    box-shadow: 0 0 0 5px #ffffff, 0 4px 12px rgba(29, 78, 216, .28);
    transition: transform .25s ease;
  }
  body main #mp .mp-j-step:hover .mp-j-node { transform: scale(1.1); }
  body main #mp .mp-j-period {
    padding: 4px 10px; border-radius: 999px;
    background: #ffffff; border: 1px solid var(--mp-line);
    font-family: var(--sans); font-size: .72rem; font-weight: 700;
    color: var(--mp-soft) !important;
    white-space: nowrap;
  }

  body main #mp .mp-j-card {
    flex: 1; display: flex; flex-direction: column;
    padding: 20px; border-radius: 16px;
    background: var(--mp-bg); border: 1px solid var(--mp-line);
    transition: all .25s ease;
  }
  body main #mp .mp-j-step:hover .mp-j-card {
    background: #ffffff;
    border-color: var(--mp-accent-border);
    box-shadow: 0 14px 28px -10px rgba(15, 23, 42, .1);
    transform: translateY(-3px);
  }
  body main #mp .mp-j-h3 {
    margin: 0 0 8px !important;
    font-family: var(--sans) !important;
    font-size: 1.02rem !important; font-weight: 700 !important;
    line-height: 1.3 !important; letter-spacing: -.01em !important;
    color: var(--mp-ink) !important; -webkit-text-fill-color: var(--mp-ink) !important;
  }
  body main #mp .mp-j-h3::before,
  body main #mp .mp-j-h3::after { content: none !important; }
  body main #mp .mp-j-desc {
    margin: 0 0 16px;
    font-family: var(--sans); font-size: .88rem; line-height: 1.62;
    color: var(--mp-soft) !important;
  }
  body main #mp .mp-j-foot {
    margin-top: auto; padding-top: 12px;
    border-top: 1px dashed var(--mp-line);
  }
  body main #mp .mp-j-tag {
    display: inline-flex; align-items: center; gap: 6px;
    font-family: var(--sans); font-size: .74rem; font-weight: 700;
    color: var(--mp-accent) !important;
  }
  body main #mp .mp-j-tag svg { width: 14px; height: 14px; flex: none; }

  /* ---------- 4. PREVIOUS / NEXT MEMBER PAGER ---------- */
  body main #mp .mp-pager {
    display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px; margin-top: 32px;
  }
  body main #mp .mp-pg {
    display: flex; align-items: center; gap: 16px;
    padding: 18px 22px; border-radius: 18px;
    background: var(--mp-surface); border: 1px solid var(--mp-line);
    box-shadow: var(--mp-shadow);
    transition: all .25s ease;
  }
  body main #mp .mp-pg-next { justify-content: flex-end; text-align: right; }
  body main #mp .mp-pg:hover {
    transform: translateY(-3px); border-color: var(--mp-accent-border);
    box-shadow: var(--mp-shadow-lg);
  }
  body main #mp .mp-pg-icon {
    flex: none; display: grid; place-items: center;
    width: 40px; height: 40px; border-radius: 12px;
    color: var(--mp-accent) !important; background: var(--mp-accent-soft);
    transition: all .2s ease;
  }
  body main #mp .mp-pg-icon svg { width: 17px; height: 17px; }
  body main #mp .mp-pg:hover .mp-pg-icon { background: var(--mp-accent); color: #ffffff !important; }
  body main #mp .mp-pg-av {
    flex: none; width: 52px; height: 52px; border-radius: 14px; overflow: hidden;
    background: var(--mp-bg); border: 1px solid var(--mp-line);
  }
  body main #mp .mp-pg-av img { width: 100%; height: 100%; object-fit: cover; object-position: center top; }
  body main #mp .mp-pg-t { display: flex; flex-direction: column; min-width: 0; }
  body main #mp .mp-pg-t small {
    font-family: var(--sans); font-size: .7rem; font-weight: 700;
    letter-spacing: .08em; text-transform: uppercase;
    color: var(--mp-accent) !important; margin-bottom: 2px;
  }
  body main #mp .mp-pg-t b {
    font-family: var(--sans); font-size: 1.02rem; font-weight: 700;
    color: var(--mp-ink) !important;
  }
  body main #mp .mp-pg-t em {
    font-style: normal; font-family: var(--sans); font-size: .8rem;
    color: var(--mp-muted) !important;
  }

  /* ===== scroll IN / OUT ===== */
  html.mp-js body main #mp [data-mp] { transition: opacity .75s var(--ease), transform .85s var(--ease), box-shadow .3s ease, border-color .25s; will-change: opacity, transform; }
  html.mp-js body main #mp [data-mp]:not(.mp-in)         { opacity: 0 !important; transform: translateY(36px) scale(.98); }
  html.mp-js body main #mp [data-mp="left"]:not(.mp-in)  { transform: translateX(-44px) scale(.98); }
  html.mp-js body main #mp [data-mp="right"]:not(.mp-in) { transform: translateX(44px) scale(.98); }
  html.mp-js body main #mp [data-mp].mp-up:not(.mp-in)   { transform: translateY(-32px) scale(.98); }
  html.mp-js body main #mp [data-mp].mp-down:not(.mp-in) { transform: translateY(36px) scale(.98); }
  html.mp-js body main #mp [data-mp].mp-in               { opacity: 1 !important; transform: none; }
  html.mp-js body main #mp .mp-pg.mp-in:hover            { transform: translateY(-3px); }

  html.mp-js body main #mp [data-mp-stagger] > * { transition: opacity .55s var(--ease), transform .65s var(--ease), background .2s, color .2s, border-color .2s; transition-delay: var(--sd, 0s); }
  html.mp-js body main #mp [data-mp-stagger]:not(.mp-sin) > * { opacity: 0 !important; transform: translateY(16px); }
  html.mp-js body main #mp [data-mp-stagger].mp-sin > *     { opacity: 1 !important; transform: none; }

  /* ===== responsive ===== */
  @media (max-width: 1024px) {
    body main #mp .mp-j-track { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 22px; }
    body main #mp .mp-j-track::before { display: none; }
  }
  @media (max-width: 980px) {
    body main #mp .mp-hero { grid-template-columns: 1fr; }
    body main #mp .mp-visual { max-width: 310px; }
    body main #mp .mp-layout { grid-template-columns: minmax(0, 1fr); }
    body main #mp .mp-side { position: static; }
  }
  @media (max-width: 720px) {
    body main #mp .mp-duo,
    body main #mp .mp-tasks,
    body main #mp .mp-pager { grid-template-columns: 1fr; }
  }
  @media (max-width: 640px) {
    body main #mp .mp-d1 { display: none; }
    body main #mp .mp-stats div { padding-right: 18px; margin-right: 18px; }
    body main #mp .mp-cta .mp-btn { flex: 1 1 100%; }
    body main #mp .mp-social { grid-template-columns: 1fr; }
    body main #mp .mp-j-track { grid-template-columns: 1fr; padding-left: 16px; border-left: 2px solid var(--mp-accent-border); }
    body main #mp .mp-j-node { margin-left: -34px; }
    body main #mp .mp-pg-next { justify-content: flex-start; text-align: left; flex-direction: row-reverse; }
    body main #mp .mp-pg-next .mp-pg-icon { display: none; }
  }
  </style>

  <script>
  (function () {
    var sec = document.getElementById('mp');
    if (!sec) return;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- email: Gmail on desktop, mailto: (mail app) on phones ---------- */
    if (/Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent)) {
      [].forEach.call(sec.querySelectorAll('a[data-mailto]'), function (a) {
        a.href = a.getAttribute('data-mailto');
        a.removeAttribute('target');
      });
    }

    /* ---------- copy buttons ---------- */
    [].forEach.call(sec.querySelectorAll('[data-mp-copy]'), function (b) {
      var label = b.querySelector('span'), old = label ? label.textContent : '';
      function ok() {
        b.classList.add('done'); if (label) label.textContent = 'Copied!';
        setTimeout(function () { b.classList.remove('done'); if (label) label.textContent = old; }, 1800);
      }
      function fallback(text) {
        var t = document.createElement('textarea');
        t.value = text; t.style.position = 'fixed'; t.style.opacity = '0';
        document.body.appendChild(t); t.select();
        try { document.execCommand('copy'); ok(); } catch (e) {}
        document.body.removeChild(t);
      }
      b.addEventListener('click', function () {
        var text = b.getAttribute('data-mp-copy');
        if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(text).then(ok, function () { fallback(text); });
        else fallback(text);
      });
    });

    /* ---------- social links ---------- */
    sec.addEventListener('click', function (e) {
      var a = e.target.closest ? e.target.closest('.mp-social a') : null;
      if (!a) return;
      var href = a.getAttribute('href');
      if (!href || href === '#') return;
      e.preventDefault(); e.stopPropagation();
      window.open(href, '_blank', 'noopener');
    }, true);

    /* ---------- count up ---------- */
    var counters = sec.querySelectorAll('[data-count]');
    function countUp(el) {
      var to = parseInt(el.getAttribute('data-count'), 10) || 0;
      if (reduce || to < 1) { el.textContent = to; return; }
      var t0 = null, dur = 900;
      el.textContent = '0';
      function step(ts) {
        if (t0 === null) t0 = ts;
        var p = Math.min((ts - t0) / dur, 1);
        el.textContent = Math.round(to * (1 - Math.pow(1 - p, 3)));
        if (p < 1) requestAnimationFrame(step);
      }
      requestAnimationFrame(step);
    }

    /* ---------- subtle photo tilt (desktop only) ---------- */
    var vis = sec.querySelector('[data-mp-tilt]');
    if (vis && !reduce && window.matchMedia && window.matchMedia('(hover: hover)').matches) {
      var ph = vis.querySelector('.mp-photo');
      ph.style.transition = 'transform .35s ease';
      vis.addEventListener('mousemove', function (e) {
        var r = vis.getBoundingClientRect();
        var x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
        ph.style.transform = 'perspective(1000px) rotateY(' + (x * 7) + 'deg) rotateX(' + (-y * 7) + 'deg)';
      });
      vis.addEventListener('mouseleave', function () { ph.style.transform = ''; });
    }

    /* ---------- scroll in / out ---------- */
    var els = sec.querySelectorAll('[data-mp]');
    var lists = sec.querySelectorAll('[data-mp-stagger]');
    [].forEach.call(lists, function (ul) {
      [].forEach.call(ul.children, function (li, i) { li.style.setProperty('--sd', (i * 0.07) + 's'); });
    });

    if (reduce || !('IntersectionObserver' in window)) return;
    document.documentElement.classList.add('mp-js');

    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        var el = en.target;
        if (en.isIntersecting) { el.classList.remove('mp-up', 'mp-down'); el.classList.add('mp-in'); }
        else { el.classList.remove('mp-in'); el.classList.add(en.boundingClientRect.top < 0 ? 'mp-up' : 'mp-down'); }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
    [].forEach.call(els, function (el) { io.observe(el); });

    var io2 = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) en.target.classList.add('mp-sin');
        else en.target.classList.remove('mp-sin');
      });
    }, { threshold: 0.2 });
    [].forEach.call(lists, function (ul) { io2.observe(ul); });

    var done = false;
    var st = sec.querySelector('.mp-stats');
    if (st && counters.length) {
      new IntersectionObserver(function (entries) {
        if (done || !entries[0].isIntersecting) return;
        done = true; [].forEach.call(counters, countUp);
      }, { threshold: 0.4 }).observe(st);
    }
  })();
  </script>
</section>
</main>