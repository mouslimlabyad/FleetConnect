/** Checks made before a build. Run: npm test */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { problemes } from '../scripts/verifier-config.mjs';

test('adresse de l\'API : refusée si un téléphone ne peut pas l\'utiliser', () => {
  for (const u of [undefined, '', 'fleet', 'http://location.ma/api/v1', 'https://localhost/api/v1', 'https://192.168.1.20/fleetconnect/api/v1',
    'https://votre-domaine.ma/api/v1', 'https://example.com/api/v1', 'https://location.ma/', 'https://location.ma/api/v1/vehicules']) {
    for (const profil of ['preview', 'production']) assert.notEqual(problemes(profil, u).length, 0, `${profil} ${u}`);
  }
});

test('adresse acceptée', () => {
  assert.deepEqual(problemes('production', 'https://location.ma/api/v1'), []);
  assert.deepEqual(problemes('preview', 'https://test.location.ma/fleetconnect/api/v1/'), []);
  assert.deepEqual(problemes('development', ''), []);
});

test('eas.json : chaque profil a son environnement, aucune adresse inventée', () => {
  const texte = readFileSync(new URL('../eas.json', import.meta.url), 'utf8');
  for (const [nom, profil] of Object.entries(JSON.parse(texte).build)) assert.equal(profil.environment, nom);
  assert.doesNotMatch(texte, /https?:/);
});
