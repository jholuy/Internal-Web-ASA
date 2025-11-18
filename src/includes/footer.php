<?php
$footerBirthdays = [];
$footerBirthdayLabel = date('d F Y');

if (isset($birthdaysToday) && is_array($birthdaysToday)) {
		$footerBirthdays = $birthdaysToday;
}

if (isset($todayBirthdayLabel) && is_string($todayBirthdayLabel) && $todayBirthdayLabel !== '') {
		$footerBirthdayLabel = $todayBirthdayLabel;
}

$footerBaseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>

<footer class="mt-auto px-6 pt-6 pb-4 text-center text-sm text-slate-500 dark:text-slate-400">
	<p>© <?= date('Y') ?> PT. Artha Solusi Aditama. All rights reserved.</p>
</footer>

<section id="birthday-strip" class="birthday-strip" data-birthday-count="<?= count($footerBirthdays) ?>" data-banner-date="<?= date('Y-m-d') ?>">
	<button type="button" class="birthday-strip__close" aria-label="Tutup pengingat ulang tahun" id="birthday-strip-close">&times;</button>
	<div class="birthday-strip__title">
		<span>🎂 Ulang Tahun Hari Ini</span>
		<span class="birthday-strip__date"><?= htmlspecialchars($footerBirthdayLabel) ?></span>
	</div>
	<?php if (!empty($footerBirthdays)): ?>
		<div class="birthday-strip__list">
			<?php foreach ($footerBirthdays as $birthdayUser):
				$profileUrl = ($footerBaseUrl !== ''
						? $footerBaseUrl . '/dashboard.php?page=profile&user_id=' . (int)$birthdayUser['id']
						: './dashboard.php?page=profile&user_id=' . (int)$birthdayUser['id']);
			?>
				<a class="birthday-strip__link" href="<?= htmlspecialchars($profileUrl) ?>">
					<span><?= htmlspecialchars($birthdayUser['full_name'] ?? '-') ?></span>
					<span class="birthday-strip__username">@<?= htmlspecialchars($birthdayUser['username'] ?? '-') ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	<?php else: ?>
		<div class="birthday-strip__empty">Tidak ada karyawan yang berulang tahun hari ini.</div>
	<?php endif; ?>
</section>

<script>
(function () {
	const birthdayStrip = document.getElementById('birthday-strip');
	if (!birthdayStrip) {
		return;
	}

		const birthdayCloseBtn = document.getElementById('birthday-strip-close');
		const bannerDate = birthdayStrip.getAttribute('data-banner-date') || '';
		const storageKey = 'birthday-strip-dismissed-' + bannerDate;

	try {
		if (sessionStorage.getItem(storageKey) === '1') {
			birthdayStrip.style.display = 'none';
			return;
		}
	} catch (err) {
		console.warn('Birthday banner session storage unavailable:', err);
	}

	birthdayCloseBtn?.addEventListener('click', function () {
		birthdayStrip.style.display = 'none';
		try {
			sessionStorage.setItem(storageKey, '1');
		} catch (err) {
			console.warn('Failed to persist birthday banner dismissal:', err);
		}
	});
})();
</script>
