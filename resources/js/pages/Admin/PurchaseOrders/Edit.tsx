import PoForm from '@/components/inventory/PoForm';

/** Edit PO — props: po, suppliers, currencies, units, spk_msps, spk_lines_by_spk. */
export default function Edit({ po, suppliers, currencies, units, spk_msps, spk_lines_by_spk }: any) {
  return (
    <PoForm
      mode="edit"
      po={po}
      suppliers={suppliers}
      currencies={currencies}
      units={units}
      spk_msps={spk_msps}
      spk_lines_by_spk={spk_lines_by_spk}
    />
  );
}
