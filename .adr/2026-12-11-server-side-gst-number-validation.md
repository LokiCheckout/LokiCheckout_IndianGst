# Validate the GST Number on the server and in the address book

- Date: 2026-12-11
- Status: Accepted

## Context
The GST Number was only validated in the checkout, through the Loki component validators that run when a field is saved via AJAX. The `required` validator is skipped for requests that are not AJAX, and an empty field is often never posted. Placing an order did not check the GST Number again, so the setting `loki_checkout/indian_gst/required` and the GSTIN format check could be bypassed.

The `customer_address` attribute `gst_number` had no validation rules or input filter. Through the address book, customer registration, REST or imports, any string (including HTML) could be stored. That value was copied via `etc/fieldset.xml` into the quote address and by `CopyGstNumberToOrderAddress` into the order address. There, the `varchar(32)` columns silently truncated longer values. The attribute was also enabled in `customer_account_edit` (a customer form, not an address form) and in `customer_register_address`.

Posting an array as the value of the GST Number component caused an "Array to string conversion" error in `AddressFieldRepository::saveValue()`.

## Decision
- Add the quote validation rule `LokiCheckout\IndianGst\Validator\Quote\GstNumberValidationRule`. It checks the billing address, and the shipping address of non-virtual quotes. For addresses in India, it rejects an empty GST Number when the setting is enabled, and any GST Number that `IndianGstNumberValidator` rejects. The rule is registered in `Magento\Quote\Model\ValidationRules\QuoteValidationComposite`, so placing an order fails, and in the Loki Checkout step validators `VirtualBillingStepValidator` and `VirtualOneStepValidator`.
- Add the data patch `LokiCheckout\IndianGst\Setup\Patch\Data\UpdateGstNumberAttributeValidation`. It sets `validate_rules` to exactly 15 alphanumeric characters and `input_filter` to `striptags`. It also limits `used_in_forms` to `adminhtml_checkout`, `adminhtml_customer_address` and `customer_address_edit`. The original patch is left unchanged because it has already been applied on installed shops.
- `CopyGstNumberToOrderAddress` now uppercases the value, removes whitespace, and only copies it if it is a valid GSTIN.
- `GstNumberRepository::saveValue()` ignores non-scalar values.

## Consequences
- Backward compatibility: placing an order with an Indian address now fails when the GST Number is invalid, or empty while required. Existing customer address values that do not match the new rules stay stored. They fail validation the next time the address is saved, and are no longer copied to orders.
- Changed method signatures: `LokiCheckout\IndianGst\Config\Config::isGstNumberRequired(): bool` → `isGstNumberRequired(?int $storeId = null): bool`. `CopyGstNumberToOrderAddress` gets the constructor dependency `IndianGstNumberValidator`.
- Configuration, DB schema, DI, events, API: new quote validation rule in `etc/di.xml`. `customer_eav_attribute.validate_rules` and `input_filter` of `gst_number` are updated, and `customer_form_attribute` rows for `customer_account_edit`, `customer_register_address` and `adminhtml_customer` are removed. No schema changes.
- Behavior: the GST Number field is no longer shown on the customer registration form. The address book rejects GST Numbers that are not 15 alphanumeric characters, and strips HTML tags from them.

## Upgrade notes
Run `bin/magento setup:upgrade` to apply the data patch. Shops that need the GST Number in other customer forms can add those forms back via their own data patch.
