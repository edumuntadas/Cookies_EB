=== Cookies_EB ===
Contributors: eb
Tags: cookies, rgpd, gdpr, consent
Requires at least: 5.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Bàner de cookies senzill que bloqueja scripts fins que el visitant els accepta.

== Installation ==

1. A WordPress: Plugins > Afegeix-ne un > Penja un plugin, i tria Cookies_EB.zip (el de la release, no el «Source code» de GitHub).
2. Activa'l i ves a «Cookies_EB» al menú lateral.
3. Enganxa el codi d'analítica i màrqueting a la seva categoria i treu-lo d'on fos abans.
4. Buida la memòria cau i comprova-ho en una finestra privada.

== Contingut incrustat ==

Per bloquejar un iframe posat a mà (YouTube, mapes...), fes servir data-cookies-eb-src en lloc de src:

<iframe data-cookies-eb="marketing" data-cookies-eb-src="https://www.youtube-nocookie.com/embed/ID"></iframe>

== Limitacions ==

* No detecta cookies automàticament ni bloqueja el que carreguen altres plugins o el tema.
* No desa cap registre dels consentiments al servidor.
* Només s'esborren les cookies pròpies del lloc, no les de tercers.
* El plugin no garanteix per si sol el compliment legal.

== Changelog ==

= 1.0.0 =
* Versió inicial, amb actualitzacions des de les releases de GitHub.
