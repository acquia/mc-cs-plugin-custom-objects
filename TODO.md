# TODO / Known follow-ups (Mautic 7)

Backlog after the Mautic 7 compatibility work in
[#388](https://github.com/acquia/mc-cs-plugin-custom-objects/pull/388).

The plugin is validated on Mautic 7.2.x for the UI, unit and functional
suites. The items below are the remaining gaps and are intentionally out of
scope of that PR.

## API Platform 4 migration (highest priority)

The entities still declare API Platform 2 annotations. Mautic 7 ships API
Platform 4.3, so the standalone REST API is not registered today:
`/api/v2/custom_objects`, `/api/v2/custom_fields`, `/api/v2/custom_items`,
`/api/v2/custom_field_options`.

- [ ] `Entity/CustomObject.php`: replace `@ApiResource` with `#[ApiResource]`
  and explicit operations (`GetCollection`, `Post`, `Get`, `Patch`, `Delete`),
  keeping the current security expressions.
- [ ] `Entity/CustomField.php`: same, plus `#[ApiFilter(SearchFilter::class,
  properties: ['alias' => 'partial'])]`; replace `@ApiSubresource` on
  `getOptions()`.
- [ ] `Entity/CustomFieldOption.php`: same migration.
- [ ] `Entity/CustomItem.php`: same migration, keeping the dynamic
  `custom_objects:[customObject]:*` permissions.
- [ ] Replace `@ApiProperty(attributes: ['openapi_context' => ...])` with the
  API Platform 4 `#[ApiProperty(openapiContext: ...)]` form.
- [ ] Convert serializer `@Groups` annotations to `#[Groups]` attributes
  (Symfony 7 serializer) where still needed.
- [ ] Verify resource discovery for plugin entities
  (`php bin/console debug:router | grep custom_`).
- [ ] Check `DataPersister/CustomItemDataPersister` and the
  `api_platform.data_persister` tag against API Platform 4
  (`ProcessorInterface`).
- [ ] Implement/verify the listener that resolves `[customObject]` in
  permission expressions; Mautic 7 core only exercises it in tests.
- [ ] Unskip `Tests/Functional/ApiPlatform/*` (the guard currently checks the
  removed `ApiPlatform\Core\Api\IriConverterInterface`).
- [ ] Update JSON-LD expectations (`@id`, `@type`) and error payloads for
  API Platform 4.
- [ ] Run the full API functional suite on Mautic 7.2.x with MySQL 8.4.

## Other follow-ups

- [ ] **Dynamic Content**: `EmailWithCustomObjectDynamicContentFunctionalTest::testDynamicContentEmail`
  is skipped; custom object filters in Dynamic Content need a follow-up.
- [ ] **Permissions**: validate with a non-admin user and review the
  `permissions` section of `Config/config.php` for Mautic 7.
- [ ] **Import/Export/Reports**: code exists but is untested on Mautic 7.
- [ ] **Upgrade path**: test a real Mautic 4/5 database upgrade to 7,
  including MariaDB (`ALTER TABLE mautic_custom_field MODIFY COLUMN params
  longtext ...`, see README).
- [ ] **Fulltext search**: `MATCH ... AGAINST` was replaced by `LIKE` for DBAL
  3 compatibility; evaluate a DBAL 3-compatible fulltext alternative if search
  performance matters.
- [ ] **Upstream CI**: GitHub uses the base-branch workflow for
  `pull_request`, so the upstream PR still runs the old Mautic 4.4 workflow
  until the workflow change is merged. Fork CI is green (unit + functional,
  PHP 8.2/8.3, MySQL 8.4).
- [ ] **Core dependency**: Mautic 7.2.3 still needs
  [mautic/mautic#17977](https://github.com/mautic/mautic/pull/17977) for plugin
  installation (`messenger_messages`); remove the local backport once a release
  contains the fix.

## Done

- [x] Mautic 7 compatibility (entities, forms, views, routes).
- [x] Unit suite on PHPUnit 11 (614 tests).
- [x] Functional suite on Mautic 7 (90 tests, 43 documented skips).
- [x] CI: unit + functional, PHP 8.2/8.3, MySQL 8.4.
- [x] Lookup modal/tab markup fix and tab badges after link/unlink.
