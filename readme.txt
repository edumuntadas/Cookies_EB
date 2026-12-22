=== Cookies_EB ===
Contributors: eb
Tags: cookies, rgpd, gdpr, consent
Requires at least: 5.9
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Bàner de cookies senzill que bloqueja scripts fins que el visitant els accepta.

== Installation ==

1. A WordPress: Plugins > Afegeix-ne un > Penja un plugin, i tria Cookies_EB.zip (el de la release, no el «Source code» de GitHub).
2. Activa'l i ves a «Cookies_EB» al menú lateral.
3. Enganxa el codi d'analítica i màrqueting a la seva categoria i treu-lo d'on fos abans.
4. Buida la memòria cau i comprova-ho en una finestra privada.

== Quins codis hi van ==

Són els codis de seguiment dels serveis externs, sencers, amb les etiquetes <script>.

* Analítiques: Google Analytics (gtag/js, G-XXXXXXX).
* Màrqueting: Meta Pixel (fbq) i Google Ads (AW-XXXXXXX).

Si els posa un plugin (Site Kit, MonsterInsights...) o el tema, desactiva'ls allà abans.
Si no en fas servir cap, deixa els camps buits: amb només cookies imprescindibles
potser no et cal el bàner (revisa els vídeos i mapes incrustats).

== Contingut incrustat ==

Per bloquejar un iframe posat a mà (YouTube, mapes...), fes servir data-cookies-eb-src en lloc de src:

<iframe data-cookies-eb="marketing" data-cookies-eb-src="https://www.youtube-nocookie.com/embed/ID"></iframe>

== Limitacions ==

* «Analitza la web» només busca serveis coneguts a l'HTML: no llista cookies ni veu el que
  es carrega des del navegador (p. ex. des de Google Tag Manager).
* No bloqueja el que carreguen altres plugins o el tema.
* No desa cap registre dels consentiments al servidor.
* Només s'esborren les cookies pròpies del lloc, no les de tercers.
* El plugin no garanteix per si sol el compliment legal.

== Changelog ==

= 1.4.0 =
* La icona flotant se substitueix per un enllaç «Cookies» al final de la pàgina, a la dreta.

= 1.3.3 =
* Correcció: alguns temes posaven un marc vermell a la icona de la galeta.

= 1.3.2 =
* L'enllaç del lloc web del plugin apunta a elisabetblanch.com/cookies-eb.

= 1.3.1 =
* La icona del botó flotant es mostra sense marc.

= 1.3.0 =
* El botó flotant mostra una icona de galeta, o la imatge que triïs.

= 1.2.0 =
* Assistent de configuració pas a pas (Google Analytics, Google Ads i Meta Pixel).

= 1.1.0 =
* Botó «Analitza la web»: busca serveis coneguts a les pàgines del lloc.

= 1.0.1 =
* Instruccions de configuració a la pàgina del plugin.

= 1.0.0 =
* Versió inicial, amb actualitzacions des de les releases de GitHub.
