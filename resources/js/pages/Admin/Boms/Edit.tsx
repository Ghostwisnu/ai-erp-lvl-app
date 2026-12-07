import BomForm from '@/components/document-control/BomForm';

/** Edit BOM — props: bom + brands, fg_items, material_items, departments. */
export default function Edit({ bom, brands, fg_items, material_items, departments }: any) {
  return (
    <BomForm
      bom={bom}
      brands={brands}
      fg_items={fg_items}
      material_items={material_items}
      departments={departments}
    />
  );
}
