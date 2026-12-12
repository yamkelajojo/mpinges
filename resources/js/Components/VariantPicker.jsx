import { ChoiceList, Text } from '@shopify/polaris';

// Size x color picker (D10). Emits the selected variant id.
export function VariantPicker({ variants, value, onChange }) {
  const options = (variants ?? []).map((v) => ({
    label: `${v.size} / ${v.color_name}`,
    value: String(v.id),
    disabled: v.stock <= 0,
  }));

  return (
    <div>
      <Text as="h3" variant="headingMd">
        Size &amp; color
      </Text>
      <ChoiceList
        title="Size and colour"
        titleHidden
        selected={value ? [String(value)] : []}
        choices={options}
        onChange={(vals) => onChange(Number(vals[0]))}
        allowMultiple={false}
      />
    </div>
  );
}
