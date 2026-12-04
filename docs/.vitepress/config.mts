import { defineConfig } from 'vitepress'

const methods = ['saw', 'wp', 'topsis', 'ahp', 'moora', 'vikor', 'promethee', 'electre', 'fuzzy-ahp', 'fuzzy-topsis']
const names: Record<string, string> = {
  saw: 'SAW', wp: 'WP', topsis: 'TOPSIS', ahp: 'AHP', moora: 'MOORA',
  vikor: 'VIKOR', promethee: 'PROMETHEE II', electre: 'ELECTRE I',
  'fuzzy-ahp': 'Fuzzy AHP', 'fuzzy-topsis': 'Fuzzy TOPSIS',
}

function sidebar(prefix: string, id: boolean) {
  return [
    {
      text: id ? 'Panduan' : 'Guide',
      items: [
        { text: id ? 'Memulai' : 'Getting started', link: `${prefix}/guide/getting-started` },
        { text: id ? 'Pembobotan' : 'Weighting', link: `${prefix}/guide/weighting` },
        { text: id ? 'Konversi nilai' : 'Value conversion', link: `${prefix}/guide/scales` },
        { text: id ? 'Keputusan kelompok' : 'Group decisions', link: `${prefix}/guide/group` },
        { text: id ? 'Trace dan ekspor' : 'Trace and export', link: `${prefix}/guide/trace` },
        { text: id ? 'Mereproduksi tabel' : 'Reproducing tables', link: `${prefix}/guide/reproduce` },
      ],
    },
    {
      text: id ? 'Metode' : 'Methods',
      items: methods.map((m) => ({ text: names[m], link: `${prefix}/methods/${m}` })),
    },
  ]
}

export default defineConfig({
  title: 'Patih',
  base: '/patih/',
  cleanUrls: true,
  lastUpdated: false,
  themeConfig: { socialLinks: [{ icon: 'github', link: 'https://github.com/patih-php/patih' }] },
  locales: {
    root: {
      label: 'Bahasa Indonesia',
      lang: 'id',
      description: 'Pustaka SPK / MCDM untuk PHP dengan langkah perhitungan tercatat.',
      themeConfig: {
        nav: [{ text: 'Panduan', link: '/guide/getting-started' }, { text: 'Metode', link: '/methods/saw' }],
        sidebar: sidebar('', true),
      },
    },
    en: {
      label: 'English',
      lang: 'en',
      link: '/en/',
      description: 'Decision support (MCDM) library for PHP with traceable calculations.',
      themeConfig: {
        nav: [{ text: 'Guide', link: '/en/guide/getting-started' }, { text: 'Methods', link: '/en/methods/saw' }],
        sidebar: sidebar('/en', false),
      },
    },
  },
})
