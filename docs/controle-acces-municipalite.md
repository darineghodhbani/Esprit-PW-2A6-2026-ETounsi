# Contrôle d’accès Municipalité

Le routeur applique les rôles déclarés dans `app/routes.php`. Les pages Back Office **Services** et **Demandes** ainsi que le changement de statut des demandes exigent le rôle global `admin`. Tout compte actif portant ce rôle reçoit les mêmes droits municipaux : aucun droit lié à un identifiant personnel ni aucune autorisation municipale supplémentaire n’est requis.

Les citoyens utilisent le Front Office et ne peuvent consulter que leurs propres demandes et reçus. Les comptes ayant un autre rôle n’accèdent pas au Back Office Municipalité.

Les rôles et comptes sont enregistrés dans MySQL. Git partage le code, pas la base locale : pour qu’une coéquipière admin puisse se connecter sur une machine, son compte doit exister avec le rôle `admin` dans la base effectivement configurée par `config.local.php`. Si chaque ordinateur possède sa propre base locale, les comptes et demandes ne sont pas synchronisés entre ces bases.
