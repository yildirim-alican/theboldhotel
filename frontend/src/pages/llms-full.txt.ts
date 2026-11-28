import { defaultLang } from '../lib/data';
import { llmsTxt, textResponse } from '../lib/llms';
export const GET = () => textResponse(llmsTxt(defaultLang, true));
