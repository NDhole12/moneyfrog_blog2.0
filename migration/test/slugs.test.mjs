import { describe, it, expect } from 'vitest';
import {
  cleanSlug, assignSlugs, buildRedirects, normalisePath, pageRedirects, buildCategoryMap, buildAuthorMap, consolidateByline,
} from '../src/slugs.mjs';

describe('author consolidation (owner rule 2026-12-31: former authors are shared between Manoj Chahar and Mushtaq Kazi)', () => {
  const TO_MANOJ = ['harshada-kadam', 'pooja-vorani', 'pujan-jain', 'rohit-grover', 'shital-ufale'];
  const TO_MUSHTAQ = ['pankti-chheda', 'sanket'];

  it('keeps the two founders and gives each former author to the founder the owner chose', () => {
    expect(consolidateByline('manoj-chahar')).toBe('manoj-chahar');
    expect(consolidateByline('mushtaq-kazi')).toBe('mushtaq-kazi');
    for (const slug of TO_MANOJ) expect(consolidateByline(slug)).toBe('manoj-chahar');
    for (const slug of TO_MUSHTAQ) expect(consolidateByline(slug)).toBe('mushtaq-kazi');
  });

  it('an unknown author still falls back to Mushtaq Kazi', () => {
    expect(consolidateByline('')).toBe('mushtaq-kazi');
    expect(consolidateByline('someone-else')).toBe('mushtaq-kazi');
    expect(consolidateByline('constructor')).toBe('mushtaq-kazi');
  });

  it('old author archives point straight at the founder who now has the articles', () => {
    const map = buildAuthorMap([
      { slug: 'manoj', name: 'Manoj Chahar' },
      { slug: 'mushtaq', name: 'Mushtaq Kazi' },
      { slug: 'sanket', name: 'Sanket' },
      { slug: 'shitalufale', name: 'Shital Ufale' },
    ]);
    expect(map).toMatchObject({ manoj: 'manoj-chahar', mushtaq: 'mushtaq-kazi', sanket: 'mushtaq-kazi', shitalufale: 'manoj-chahar' });
    const redirects = buildRedirects([], {}, map);
    expect(redirects['/author/sanket/']).toBe('/author/mushtaq-kazi/');
    expect(redirects['/author/shitalufale/']).toBe('/author/manoj-chahar/');
    expect(redirects['/author/manoj/']).toBe('/author/manoj-chahar/');
  });

  it('author pages that were public on the new blog keep working after the names are removed', () => {
    const redirects = buildRedirects([], {}, buildAuthorMap([]));
    for (const slug of TO_MANOJ) expect(redirects[`/author/${slug}/`]).toBe('/author/manoj-chahar/');
    for (const slug of TO_MUSHTAQ) expect(redirects[`/author/${slug}/`]).toBe('/author/mushtaq-kazi/');
    expect(redirects['/author/manoj-chahar/']).toBeUndefined();
    expect(redirects['/author/mushtaq-kazi/']).toBeUndefined();
  });
});

describe('normalisePath (parity with Redirects::normalisePath)', () => {
  it.each([
    ['/market-outlook-december-2025%ef%bb%bf/', '/market-outlook-december-2025/'],
    ['/market-outlook-december-2025﻿', '/market-outlook-december-2025/'],
    ['//A//B?x=1', '/a/b/'],
    ['', '/'],
    ['/?utm_source=x', '/'],
    ['/Moneyfrog-School/Gilt-Fund', '/moneyfrog-school/gilt-fund/'],
    ['/a/b#frag', '/a/b/'],
  ])('%j', (input, expected) => expect(normalisePath(input)).toBe(expected));
});

describe('slugs', () => {
  it('bom slug cleaned', () => {
    expect(cleanSlug('market-outlook-december-2025%ef%bb%bf')).toBe('market-outlook-december-2025');
    expect(cleanSlug('Market﻿ Outlook!')).toBe('market-outlook');
    const [a] = assignSlugs([{ oldId: 1, type: 'post', slug: 'x%ef%bb%bf', oldPath: '/x%ef%bb%bf/', date: '2025-01-01' }]);
    expect(a.newSlug).toBe('x');
    expect(a.oldPaths).toEqual(['/x%ef%bb%bf/', '/x/']);
  });

  it('collision keeps both and maps each old URL', () => {
    const assigned = assignSlugs([
      { oldId: 2, type: 'page', slug: 'gilt-fund', oldPath: '/moneyfrog-school/gilt-fund/', date: '2026-02-01' },
      { oldId: 1, type: 'post', slug: 'gilt-fund', oldPath: '/gilt-fund/', date: '2020-01-01' },
    ]);
    const bySlug = Object.fromEntries(assigned.map((a) => [a.oldId, a.newSlug]));
    expect(bySlug).toEqual({ 1: 'gilt-fund', 2: 'gilt-fund-2' });
    const map = buildRedirects(assigned, {}, {});
    expect(map['/moneyfrog-school/gilt-fund/']).toBe('/gilt-fund-2/');
    expect(map['/gilt-fund/']).toBeUndefined(); // identity skipped
  });

  it('category redirects', () => {
    const cats = [
      { id: 509, slug: 'market', link: 'https://blog.moneyfrog.in/category/market/' },
      { id: 543, slug: 'market-market', link: 'https://blog.moneyfrog.in/category/market/market-market/' },
      { id: 68, slug: 'insurance', link: 'https://blog.moneyfrog.in/category/insurance/' },
      { id: 69, slug: 'health-insurance', link: 'https://blog.moneyfrog.in/category/insurance/health-insurance/' },
    ];
    const catMap = buildCategoryMap(cats);
    const map = buildRedirects([], catMap, { mushtaq: 'mushtaq-kazi', same: 'same' });
    expect(map['/category/market/']).toBe('/category/market-outlook/');
    expect(map['/category/market/market-market/']).toBe('/category/market-outlook/');
    expect(map['/category/market/market/']).toBe('/category/market-outlook/');
    expect(map['/category/insurance/health-insurance/']).toBe('/category/insurance/');
    expect(map['/category/insurance/']).toBeUndefined();
    expect(map['/author/mushtaq/']).toBe('/author/mushtaq-kazi/');
    expect(map['/author/same/']).toBeUndefined();
  });

  it('page redirects for non-migrated pages', () => {
    const r = pageRedirects([
      { title: 'Moneyfrog School', link: 'https://blog.moneyfrog.in/moneyfrog-school/' },
      { title: 'Contact Us', link: 'https://blog.moneyfrog.in/contact-us/' },
      { title: 'About', link: 'https://blog.moneyfrog.in/about/' },
      { title: 'Gilt', link: 'https://blog.moneyfrog.in/moneyfrog-school/gilt-fund/' },
    ]);
    expect(r).toEqual({
      '/moneyfrog-school/': '/category/guides/',
      '/contact-us/': 'https://moneyfrog.in/contact-us',
      '/about/': '/',
    });
  });

  it('R32: a post keeps the bare slug even when an older page wants it', () => {
    const assigned = assignSlugs([
      { oldId: 1, type: 'page', slug: 'gilt-fund', oldPath: '/moneyfrog-school/gilt-fund/', date: '2019-01-01' },
      { oldId: 2, type: 'post', slug: 'gilt-fund', oldPath: '/gilt-fund/', date: '2020-01-01' },
    ]);
    const post = assigned.find((a) => a.oldId === 2);
    const page = assigned.find((a) => a.oldId === 1);
    expect(post.newSlug).toBe('gilt-fund');
    expect(page.newSlug).toBe('gilt-fund-2');
    expect(page.oldPaths).toEqual(['/moneyfrog-school/gilt-fund/']);
    expect(page.droppedPaths).toEqual([]);
    const map = buildRedirects(assigned, {}, {});
    expect(map['/moneyfrog-school/gilt-fund/']).toBe('/gilt-fund-2/');
    expect(map['/gilt-fund/']).toBeUndefined();
  });

  it('within one type the oldest item still wins', () => {
    const assigned = assignSlugs([
      { oldId: 5, type: 'post', slug: 'y', oldPath: '/y/', date: '2022-01-01' },
      { oldId: 4, type: 'post', slug: 'y', oldPath: '/y/', date: '2021-01-01' },
    ]);
    expect(Object.fromEntries(assigned.map((a) => [a.oldId, a.newSlug]))).toEqual({ 4: 'y', 5: 'y-2' });
  });

  it('collision loser never claims the winner live path (post vs post, BOM twin)', () => {
    const assigned = assignSlugs([
      { oldId: 1, type: 'post', slug: 'x', oldPath: '/x/', date: '2020-01-01' },
      { oldId: 2, type: 'post', slug: 'x%ef%bb%bf', oldPath: '/x%ef%bb%bf/', date: '2021-01-01' },
    ]);
    const loser = assigned.find((a) => a.oldId === 2);
    expect(loser.newSlug).toBe('x-2');
    expect(loser.oldPaths.map(normalisePath)).not.toContain('/x/');
    expect(buildRedirects(assigned, {}, {})['/x/']).toBeUndefined();
  });

  it('empty cleaned slug falls back to item-<oldId>', () => {
    const [a] = assignSlugs([{ oldId: 77, type: 'post', slug: '%ef%bb%bf', oldPath: '/%ef%bb%bf/', date: '2020-01-01' }]);
    expect(a.newSlug).toBe('item-77');
  });

  it('school category and nested paths map to guides', () => {
    const map = buildCategoryMap([
      { id: 1, slug: 'moneyfrog-school', link: 'https://blog.moneyfrog.in/category/moneyfrog-school/' },
      { id: 2, slug: 'financial-glossary', link: 'https://blog.moneyfrog.in/category/moneyfrog-school/financial-glossary/' },
    ]);
    expect(map['/category/moneyfrog-school/']).toBe('guides');
    expect(map['/category/moneyfrog-school/financial-glossary/']).toBe('guides');
  });
});
