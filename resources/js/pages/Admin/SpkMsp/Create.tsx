import SpkMspForm from '@/components/document-control/SpkMspForm';

/** Create SPK / MSP — props: boms, selected_bom_id, selected_bom. */
export default function Create({ boms, selected_bom_id, selected_bom }: any) {
  return (
    <SpkMspForm
      mode="create"
      boms={boms}
      selected_bom_id={selected_bom_id}
      selected_bom={selected_bom}
    />
  );
}
