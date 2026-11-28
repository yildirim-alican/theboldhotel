// Saf XML sitemap index (XSLT stylesheet referansı YOK; tarayıcılar XSLT desteğini kaldırıyor).
import { settings as S } from '../lib/data';
import { textResponse } from '../lib/llms';
export const GET = () => textResponse(`<?xml version="1.0" encoding="UTF-8"?>
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <sitemap><loc>${S.site_url}/sitemap-pages.xml</loc></sitemap>
  <sitemap><loc>${S.site_url}/sitemap-images.xml</loc></sitemap>
</sitemapindex>
`, 'application/xml; charset=utf-8');
