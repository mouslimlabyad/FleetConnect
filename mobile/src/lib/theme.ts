/** FleetConnect colours and type: same "road" identity as the website. */
export const couleurs = {
  asphalte: '#1E2227',
  bitume: '#2B3038',
  marquage: '#F5C518',
  brume: '#F4F6F8',
  ligne: '#E1E5EA',
  encre: '#1E2227',
  gris: '#5D6672',
  libre: '#0F7B5F',
  occupe: '#B93815',
  blanc: '#FFFFFF',
} as const;

export const polices = {
  normal: 'Archivo_400Regular',
  moyen: 'Archivo_500Medium',
  semi: 'Archivo_600SemiBold',
  gras: 'Archivo_700Bold',
  titre: 'Archivo_800ExtraBold',
  noir: 'Archivo_900Black',
} as const;

export const rayon = { carte: 16, champ: 12, puce: 999 } as const;
