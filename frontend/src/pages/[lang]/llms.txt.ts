// Dil bazlı llms.txt: /tr/llms.txt, /en/llms.txt … (kökteki /llms.txt Türkçedir)
import { languages } from '../../lib/data';
import { llmsTxt, textResponse } from '../../lib/llms';
export const getStaticPaths = () => languages.filter((l) => l.prefix).map((l) => ({ params: { lang: l.prefix }, props: { code: l.code } }));
export const GET = ({ props }: { props: { code: string } }) => textResponse(llmsTxt(props.code));
