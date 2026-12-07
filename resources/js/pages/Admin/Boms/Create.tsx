import BomForm from '@/components/document-control/BomForm';

/** Create BOM — props: brands (+size_runs), fg_items, material_items, departments. */
export default function Create({ brands, fg_items, material_items, departments }: any) {
  return (
    <BomForm
      brands={brands}
      fg_items={fg_items}
      material_items={material_items}
      departments={departments}
    />
  );
}
