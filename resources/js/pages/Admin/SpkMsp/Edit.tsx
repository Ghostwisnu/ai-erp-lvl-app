import SpkMspForm from '@/components/document-control/SpkMspForm';

/** Edit SPK / MSP — props: spk_msp, boms. */
export default function Edit({ spk_msp, boms }: any) {
  return <SpkMspForm mode="edit" spk_msp={spk_msp} boms={boms} />;
}
