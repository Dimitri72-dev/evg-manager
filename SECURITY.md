# Sécurité

## Signaler une faille

Ne la décrivez pas dans un ticket public. Utilisez le [signalement privé de GitHub](https://github.com/Dimitri72-dev/evg-manager/security/advisories/new) :
version concernée, étapes pour reproduire, conséquences possibles. N'y joignez aucune donnée personnelle réelle.

EVG Manager est tenu bénévolement : aucun délai de réponse n'est garanti et il n'y a pas de prime. Merci de laisser le temps de
publier un correctif avant d'en parler publiquement. Testez sur votre propre installation, jamais sur celle d'autrui.

## Versions suivies

Seule la dernière version publiée reçoit des correctifs.

## Limites connues

- L'hébergeur a accès à la base et aux sauvegardes, qui ne sont pas chiffrées. Il peut lire les votes d'un sondage anonyme jusqu'à sa clôture.
- Un lien privé donne accès à l'espace du participant à toute personne qui le possède, jusqu'à sa révocation ou son expiration.
- Retirer un co-organisateur ne révoque pas les liens privés qu'il a créés.

La conception est décrite dans [ARCHITECTURE.md](docs/ARCHITECTURE.md).
