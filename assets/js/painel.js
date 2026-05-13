/**
 * Painel — interações globais.
 * Alpine cobre `menu` toggle (sidebar mobile) via x-data no <body>.
 * Aqui ficam só comportamentos extras leves.
 */
(function () {
	'use strict';

	// Fecha o menu mobile ao clicar em um link da nav
	document.addEventListener('click', function (e) {
		const link = e.target.closest('.csk-nav__item');
		if (!link) return;
		if (window.innerWidth > 980) return;
		const body = document.querySelector('.csk-body');
		if (body && window.Alpine) {
			body.__x?.$data && (body.__x.$data.menu = false);
		}
	});

	// Atalho global "/" foca a busca
	document.addEventListener('keydown', function (e) {
		if (e.key !== '/') return;
		if (e.target && /^(input|textarea|select)$/i.test(e.target.tagName)) return;
		const search = document.querySelector('.csk-search input[type="search"]');
		if (search) {
			e.preventDefault();
			search.focus();
		}
	});
})();
