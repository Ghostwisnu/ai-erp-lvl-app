import PoForm from '@/components/inventory/PoForm';

/**
 * Create PO — props: suppliers, currencies, units, spk_msps,
 * selected_spk_msp_ids, default_lines, spk_lines_by_spk.
 */
export default function Create({
  suppliers,
  currencies,
  units,
  spk_msps,
  selected_spk_msp_ids,
  default_lines,
  spk_lines_by_spk,
}: any) {
  return (
    <PoForm
      mode="create"
      suppliers={suppliers}
      currencies={currencies}
      units={units}
      spk_msps={spk_msps}
      selected_spk_msp_ids={selected_spk_msp_ids}
      default_lines={default_lines}
      spk_lines_by_spk={spk_lines_by_spk}
    />
  );
}
