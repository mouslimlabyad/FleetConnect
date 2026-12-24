/**
 * FleetConnect colours and type. Sprint 18: "charbon, rouge et or", same identity as the website.
 * Charcoal ground, deep red bands, a thin gold line between them.
 * Red (rouge) = actions only, never an error. Gold (marquage) = lines and highlights, takes dark text.
 * The older names are kept so every screen follows: brume is now the charcoal ground,
 * encre the light text, asphalte the darkest charcoal (headers, tab bar).
 */
export const couleurs = {
  asphalte: '#141415',      // headers, tab bar
  bitume: '#2A2A2D',        // photo placeholders
  marquage: '#C9A45C',      // gold: lines, highlights, active tab
  brume: '#1B1B1D',         // screen ground (charcoal)
  surface: '#232326',       // cards, sheets, fields
  ligne: '#3A3A3E',
  encre: '#EDEAE4',         // text
  gris: '#B5AFA6',          // secondary text, readable on charcoal and on the red band
  libre: '#3FBF8F',
  occupe: '#F2877F',        // real problems only (an error message)
  blanc: '#FFFFFF',
  rouge: '#B3121F',         // actions
  rougeProfond: '#7E0A13',  // bands
  champagne: '#F3E6C8',     // display headings
  orClair: '#E9D7AE',       // links and outline buttons
  surRouge: '#F3D9C4',      // body text on the red band
} as const;

/** Badges and messages: dark versions that keep 4.5:1. Red never means "refused". */
export const tons = {
  attente: { fond: '#3A2F18', encre: '#EBCB85' },
  succes: { fond: '#16302A', encre: '#8FDDBE' },
  neutre: { fond: '#2C2C30', encre: '#C9C3B9' },
  erreur: { fond: '#3B1A1C', encre: '#F7C9C4' },
} as const;

export const polices = {
  normal: 'Manrope_400Regular',
  moyen: 'Manrope_500Medium',
  semi: 'Manrope_600SemiBold',
  gras: 'Manrope_700Bold',
  titre: 'PlayfairDisplay_600SemiBold',   // headings, car names
  noir: 'PlayfairDisplay_700Bold',        // the big titles and the brand
} as const;

export const rayon = { carte: 16, champ: 12, puce: 999 } as const;
