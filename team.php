<?php
require_once __DIR__ . '/includes/config.php';

$s = settings();

$page_title       = 'Team | The people behind Gravensoft Tech';
$page_description = 'The people and roles behind Gravensoft Tech: engineering, design, data and delivery. A small Kampala team where whoever scopes your project is one of the people who builds it.';
$page_path        = 'team.php';

$breadcrumbs = [
    ['label' => 'Home', 'href' => ''],
    ['label' => 'Team', 'href' => 'team'],
];

$team = get_team();
// Unfilled seats are never shown publicly — only named people.
$named = array_values(array_filter($team, static fn($m) => empty($m['is_placeholder']) && trim((string) $m['name']) !== ''));

// Only people who are actually listed appear in structured data.
$extra_schema = json_ld([
    '@context'    => 'https://schema.org',
    '@type'       => 'AboutPage',
    'url'         => site_url('team.php'),
    'name'        => 'Team | Gravensoft Tech',
    'description' => $page_description,
    'isPartOf'    => ['@id' => site_url('#website')],
    'about'       => ['@id' => site_url('#organization')],
]);

if ($named) {
    $extra_schema .= json_ld([
        '@context'        => 'https://schema.org',
        '@type'           => 'ItemList',
        'name'            => 'Gravensoft Tech team',
        'itemListElement' => array_map(static function ($m, $i) {
            $person = [
                '@type'       => 'Person',
                'name'        => $m['name'],
                'jobTitle'    => $m['role'],
                'description' => excerpt_text($m['bio'], 200),
                'worksFor'    => ['@id' => site_url('#organization')],
            ];
            if (!empty($m['photo'])) {
                $person['image'] = site_url($m['photo']);
            }
            $links = array_values(array_filter([$m['linkedin'] ?? '', $m['other_link'] ?? '']));
            if ($links) {
                $person['sameAs'] = $links;
            }
            return ['@type' => 'ListItem', 'position' => $i + 1, 'item' => $person];
        }, $named, array_keys($named)),
    ]);
}

/**
 * A portrait panel for someone without a photo: discipline colour, label
 * and a drawn motif of the kind of thing they build.
 */
function team_portrait(array $m): array
{
    $text = strtolower($m['role'] . ' ' . $m['skills']);
    if (preg_match('/robot|iot|embedded|esp32|firmware|hardware/', $text)) {
        $tone = 'amber'; $label = 'Robotics & IoT';
        $motif = '<path class="pm-line" d="M40 300 H120 V240 H200 M200 240 V170 H300 M120 300 V360 H260 M300 170 H360 V110"/>'
               . '<rect class="pm-fill pm-acc" x="190" y="200" width="110" height="80" rx="8"/>'
               . '<path class="pm-line" d="M205 200 v-14 M225 200 v-14 M245 200 v-14 M265 200 v-14 M285 200 v-14 M205 280 v14 M225 280 v14 M245 280 v14 M265 280 v14 M285 280 v14"/>'
               . '<circle class="pm-dot" cx="360" cy="110" r="6"/><circle class="pm-dot" cx="40" cy="300" r="5"/><circle class="pm-dot" cx="260" cy="360" r="5"/>'
               . '<path class="pm-acc" d="M300 70 a40 40 0 0 1 40 40 M300 50 a60 60 0 0 1 60 60"/>';
    } elseif (preg_match('/react|mobile|native|typescript|front/', $text)) {
        $tone = 'green'; $label = 'React & Mobile';
        $motif = '<rect class="pm-fill pm-line" x="200" y="70" width="140" height="260" rx="22"/>'
               . '<rect class="pm-acc" x="218" y="110" width="104" height="44" rx="8"/>'
               . '<path class="pm-line" d="M218 176 H322 M218 196 H290 M218 230 H322 M218 250 H270"/>'
               . '<rect class="pm-line" x="60" y="140" width="110" height="70" rx="8"/><rect class="pm-line" x="40" y="240" width="70" height="50" rx="8"/><rect class="pm-line" x="125" y="240" width="70" height="50" rx="8"/>'
               . '<path class="pm-acc" d="M115 210 V225 H75 V240 M115 225 H160 V240 M170 175 H200"/><circle class="pm-dot" cx="200" cy="175" r="5"/>';
    } else {
        $tone = 'maroon'; $label = 'AI & Web';
        $nodes = [[90, 110], [70, 220], [110, 320], [210, 150], [200, 270], [320, 110], [330, 210], [300, 320]];
        $motif = '';
        foreach ([[0, 3], [1, 3], [1, 4], [2, 4], [3, 5], [3, 6], [4, 6], [4, 7], [0, 4], [2, 7]] as [$a, $b]) {
            $motif .= '<path class="' . ($a === 3 && $b === 6 ? 'pm-acc' : 'pm-line') . '" d="M' . $nodes[$a][0] . ' ' . $nodes[$a][1] . ' L' . $nodes[$b][0] . ' ' . $nodes[$b][1] . '"/>';
        }
        foreach ($nodes as $i => [$x, $y]) {
            $motif .= $i === 6 || $i === 3 ? '<circle class="pm-dot" cx="' . $x . '" cy="' . $y . '" r="7"/>' : '<circle class="pm-fill pm-line" cx="' . $x . '" cy="' . $y . '" r="9"/>';
        }
    }
    return [
        'tone' => $tone,
        'label' => $label,
        'motif' => '<svg class="portrait__motif" viewBox="0 0 400 500" preserveAspectRatio="xMidYMin slice" aria-hidden="true">' . $motif . '</svg>',
    ];
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main id="main">

  <!-- ============================ HERO ============================ -->
  <section class="phero">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb">
        <a href="./">Home</a> <?= icon('chevron-right') ?> <span aria-current="page">Team</span>
      </nav>

      <div class="phero__grid">
        <h1 class="d1 phero__title" data-reveal>
          People behind the <span class="em">technology.</span>
        </h1>
        <div class="phero__copy" data-reveal style="--reveal-delay:80ms">
          <p class="lede">
            Engineers and designers covering software, AI, robotics, IoT and product. Small
            enough that the person who scopes your project is one of the people who builds it.
          </p>
        </div>
      </div>

      <figure class="team-photo" data-reveal style="--reveal-delay:140ms">
        <img src="assets/images/photos/team-at-work.jpg" alt="Two developers reviewing code together on a laptop" width="1600" height="1067" decoding="async">
      </figure>
    </div>
  </section>

  <!-- ======================== HOW WE WORK ========================= -->
  <section class="band band--tight">
    <div class="wrap">
      <div class="split split--top" data-reveal>
        <div>
          <h2 class="statement">One direction, held by a handful of people.</h2>

        </div>
        <div class="stack">
          <p class="lede lede--wide">
            We stay deliberately small. A large team needs a layer of coordination that a
            client ends up paying for and rarely benefits from, and it puts distance
            between the person who understood your problem and the person who writes the
            code.
          </p>
          <p class="lede lede--wide">
            Each person below owns their discipline end to end and works directly with the
            others. On most engagements you deal with two or three of them by name.
          </p>
        </div>
      </div>
    </div>
  </section>

  <!-- ========================= THE PEOPLE ========================= -->
  <section class="band band--paper">
    <div class="wrap">

      <?php if ($named): ?>
        <div class="opener" data-reveal>
          <h2 class="d2">The team.</h2>
          <p class="opener__copy lede">Who you will actually be working with.</p>
        </div>

        <div class="team team--n<?= min(count($named), 4) ?>">
          <?php foreach ($named as $i => $member): ?>
            <?php $p = empty($member['photo']) ? team_portrait($member) : null; ?>
            <article class="tcard<?= $p ? ' tcard--mono' : '' ?>" data-reveal style="--reveal-delay:<?= min($i, 5) * 60 ?>ms">
              <div class="tcard__media">
                <?php if (!$p): ?>
                  <img src="<?= esc($member['photo']) ?>" alt="<?= esc($member['name']) ?>, <?= esc($member['role']) ?>" loading="lazy" decoding="async">
                <?php else: ?>
                  <div class="portrait tone-<?= esc($p['tone']) ?>" role="img" aria-label="<?= esc($member['name']) ?>, <?= esc($member['role']) ?>">
                    <?= $p['motif'] ?>
                    <span class="portrait__disc"><?= esc($p['label']) ?></span>
                    <span class="portrait__mono"><?= esc(mb_substr($member['name'], 0, 1)) ?></span>
                  </div>
                <?php endif; ?>
              </div>
              <div class="tcard__body">
                <?php if ($p): ?><span class="tcard__disc tone-<?= esc($p['tone']) ?>"><?= esc($p['label']) ?></span><?php endif; ?>
                <h3 class="tcard__role"><?= esc($member['name']) ?></h3>
                <p class="tcard__name"><?= esc($member['role']) ?></p>
                <?php if ($member['bio']): ?>
                  <p class="tcard__bio"><?= esc(excerpt_text($member['bio'], 180)) ?></p>
                <?php endif; ?>
                <?php $skills = split_list($member['skills']); if ($skills): ?>
                  <ul class="tcard__skills">
                    <?php foreach ($skills as $skill): ?><li><?= esc($skill) ?></li><?php endforeach; ?>
                  </ul>
                <?php endif; ?>
                <?php if ($member['email'] || $member['linkedin'] || $member['other_link']): ?>
                  <div class="tcard__links">
                    <?php if ($member['email']): ?><a href="mailto:<?= esc($member['email']) ?>">Email</a><?php endif; ?>
                    <?php if ($member['linkedin']): ?><a href="<?= esc($member['linkedin']) ?>" rel="noopener">LinkedIn</a><?php endif; ?>
                    <?php if ($member['other_link']): ?><a href="<?= esc($member['other_link']) ?>" rel="noopener">Profile</a><?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if (!$named): ?>
        <p class="lede">Team members have not been published yet. Add them through the admin panel under Team.</p>
      <?php endif; ?>

    </div>
  </section>

  <!-- ========================== WORK WITH US ====================== -->
  <section class="band">
    <div class="wrap">
      <div class="split split--top" data-reveal>
        <h2 class="d3">Want to work here?</h2>
        <div>
          <p class="lede">
            We take on people who want to own a discipline rather than a ticket queue.
            If that is you, send something you have built and tell us what you would have
            done differently: that tells us more than a CV.
          </p>
          <div style="margin-top:1.75rem; display:flex; flex-wrap:wrap; gap:1rem 1.75rem; align-items:center">
            <a href="mailto:<?= esc($s['contact_email']) ?>?subject=Working%20at%20Gravensoft%20Tech" class="btn btn--ghost">
              Get in touch <?= icon('arrow-right') ?>
            </a>
            <a href="about" class="tlink">How we work <?= icon('arrow-up-right') ?></a>
          </div>
        </div>
      </div>
    </div>
  </section>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
