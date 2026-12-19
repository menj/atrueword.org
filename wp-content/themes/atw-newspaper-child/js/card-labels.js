/*
 * Cards: only the title is a link. Newspaper prints category, author and date
 * as links; removing their href turns them into plain text for keyboard and
 * screen-reader users too (the CSS pointer-events rule covers mouse users
 * before this runs and when scripts are off).
 */
document.querySelectorAll(
	'.td-module-container a.td-post-category, .td_module_wrap a.td-post-category, ' +
	'.td-module-container .td-module-meta-info a:not(.td-module-title a, .entry-title a), ' +
	'.td_module_wrap .td-module-meta-info a:not(.td-module-title a, .entry-title a)'
).forEach(function (link) {
	link.removeAttribute('href');
	link.removeAttribute('tabindex');
});
