import * as WebBrowser from 'expo-web-browser';
import { Linking } from 'react-native';
import { API_URL } from './api';

/** Website address, from the API address (…/api/v1 -> the site). */
export const SITE_URL = API_URL.replace(/\/api\/v1$/, '');

/** 06… / 07… (Morocco) -> 2126…, as the website does for WhatsApp. */
function numeroInternational(n: string): string {
  const chiffres = n.replace(/[^\d]/g, '').replace(/^00/, '');   // 00212… -> 212…
  return chiffres.startsWith('0') ? '212' + chiffres.slice(1) : chiffres;
}

export function appeler(numero: string) {
  Linking.openURL('tel:' + numero.replace(/[^\d+]/g, ''));
}

export function whatsapp(numero: string, message: string) {
  Linking.openURL(`https://wa.me/${numeroInternational(numero)}?text=${encodeURIComponent(message)}`);
}

/** Open a page of the website inside the app (booking until Sprint 16 brings it in the app). */
export function ouvrirSite(chemin: string) {
  WebBrowser.openBrowserAsync(SITE_URL + '/' + chemin.replace(/^\/+/, ''));
}
