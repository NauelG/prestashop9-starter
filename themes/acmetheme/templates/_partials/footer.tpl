{**
 * acmetheme — non-destructive footer override example
 *
 * Pattern: {extends file="parent:..."} + {block ... append}
 * The "parent:" Smarty resource resolves to _PS_PARENT_THEME_DIR_/templates/
 * (confirmed in smartyfront.config.inc.php:29 → SmartyResourceParent.php:29-47).
 *
 * Using `append` so our addition comes AFTER the parent block content.
 * Replace `append` with `prepend` or remove the modifier to fully override.
 **}
{extends file="parent:_partials/footer.tpl"}

{block name="footer_main" append}
  {* Placeholder: add theme-specific footer content here (e.g. trust badges, newsletter). *}
{/block}
