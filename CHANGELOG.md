# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.3] - 2026-12-16

### Fixed
- A line already in the cart keeps its price when the next add earns a gift. The cart was saved through the cart
  repository when its gift lines changed and again by the storefront's add. The second save took the product options
  the first one left on the lines for an update, and replaced a configurable line with a new one after the totals
  were collected, so that line showed no price until the next collection while the cart's totals were right. The
  cart is now saved through its resource model.

## [1.1.2] - 2026-12-09

### Fixed
- A cart held by two objects in one request is given one gift line, not two. Each object knows only the lines it
  read, and the platform hands the second object the lines the cart had before the first object added the gift, so
  both planned the same addition and both wrote it. The gifts a cart was given are now remembered for the request,
  by the cart's id, and the second object leaves the gift to the first.

## [1.1.1] - 2026-12-09

### Added
- Composer suggests `hryvinskyi/magento2-free-gift-admin-ui`, `hryvinskyi/magento2-free-gift-frontend` and
  `hryvinskyi/magento2-free-gift-import-amasty`.

## [1.1.0] - 2026-11-27

### Added
- The setting `free_gift/general/enabled` (default Yes; default, website and store view scope). A store view where it
  is No puts no gift line into a cart: every gift line leaves its carts without counting as declined, they store no
  spent amount, and the gift comes back at the next totals collection once the setting is Yes again.
- Past gift marks: `Model\PastGiftMark\CompositePastGiftMark` (`@api`) asks every mark registered in its `marks`
  argument, in order, and the first that finds a past gift names its rule; this module registers its own mark,
  `free_gift_rule_id`. Another module adds a mark with one item in its `di.xml`.

### Changed
- A request that carries a past gift's mark is refused before it becomes a cart line, with *<product name> was a free
  gift of an earlier order. The cart adds its free gift again when it earns one.* A storefront reorder collects the
  sentence for that item and adds the others, an admin reorder shows it and goes on, and a wish list keeps its entry.
  The cart line option `free_gift_past_rule_id` is no longer written.
- A product refused as a past gift stands for no cart line, so a flow that deletes the line of a refused product
  after a failed add leaves a bought line of the same product alone.
- The gift lines, the spent amount and the removal of a marked line read every registered mark, not only this
  module's own.
- Requires `hryvinskyi/magento2-free-gift-api` ^1.1.

## [1.0.1] - 2026-11-27

### Fixed
- Collecting the totals of a cart that holds no address yet no longer fails with a database error: such a cart earns
  no gift on that collection, because no rule was read for its discount.

## [1.0.0] - 2026-11-27

### Added
- The cart price rule action `free_gift_spent` ("Free gift for every X spent"): the rule engine applies such a rule
  with every native check and takes nothing off the lines. Discount Amount is the gifts per step, Discount Qty Step
  the amount to spend per step and Maximum Qty Discount is Applied To the most gifts (empty for no limit).
- The table `hryvinskyi_free_gift_rule_sku` with the gift SKUs of each cart price rule in their order; the SKUs are
  deleted with their rule. They are read once per request and replaced in one transaction.
- Saving a cart price rule with `free_gift_skus` (a text with one SKU per comma or line, or a list) replaces its gift
  SKUs; an empty value removes them, and a save without the key keeps them.
- The cart column `free_gift_state` with the amount spent towards each gift rule and the declined gift rules.
- The settings **Include Tax** and **Subtract Discounts** of the spent amount, per website, both on by default.
- The amount spent towards a gift rule: the base row totals of the lines the rule's actions accept, without gift
  lines, bundle children and lines added again from a past gift, with or without tax and less discounts as the
  website's settings say. Amounts are compared in whole hundredths of the base currency.
- A cart earns a rule's gifts for every whole step of spending, up to the rule's maximum.
- The gift lines of a cart are planned against the gifts it earns: missing gifts are added at price 0, quantities set
  to the earned ones, and lines nobody earns, lines of a declined rule and repeated lines of one gift are removed.
  A gift line ships free and never merges with a bought line of the same product; the order item keeps the rule id in
  its buy request.
- The gift rules of a cart address are read from the rules its totals collection already loaded; a rule counts as
  applied when the latest collection applied it to one of the address's lines.
- A gift whose product is missing, disabled, outside the cart's website or not salable is skipped without a message;
  a gift line whose product can no longer be sold, or that carries an error, is removed.
- A cart whose gift lines already match costs no second totals collection, no product load and no save; a changed
  cart is collected a second time, once, and saved unless the flow that holds it saves it right after.
- A gift line the shopper removes, in the storefront, through the web APIs or in the admin order form, declines the
  gift for that cart; a gift line the reconciliation removes itself is no decline.
- A guest cart merged into the customer's cart at login hands its declined gifts over.
- A cart line added again from a past gift (a reorder, a wish list move) is removed rather than charged, and counts
  nothing towards the spent amount; the cart gets its own gift line when it earns one.
- A product added with the buy request of a past gift gets a line of its own, so a reorder of an order holding both a
  bought unit and the gift of one product keeps the bought unit at its price.
- A cart shipped to several addresses earns no gift: its gift lines leave it and it stores no spent amount.
- The stored spent amount covers only the gift rules that apply to the cart, and a cart without lines stores none.
- A gift line cannot be edited into another line: the edit is refused with an error and the cart stays as it was.
- A gift rule whose spend per step holds pence is refused on save, since the step is stored as a whole number.
- An unsellable gift is found by one indexed stock lookup before any product load, and is not asked about again in
  the same request.
