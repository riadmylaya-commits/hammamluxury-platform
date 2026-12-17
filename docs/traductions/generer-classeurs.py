#!/usr/bin/env python3
"""Fabrique un classeur Excel de relecture par langue à partir de l'export JSON.

    php docs/traductions/exporter.php > textes.json
    python3 docs/traductions/generer-classeurs.py textes.json dossier-de-sortie [langues]

Sans liste de langues : les trois langues proposées (fr en es). L'arabe, suspendu, se demande explicitement (… ar).
"""
import json
import sys
from openpyxl import Workbook
from openpyxl.styles import Alignment, Font, PatternFill
from openpyxl.worksheet.datavalidation import DataValidation

LANGUES = {'fr': 'Français', 'en': 'Anglais', 'es': 'Espagnol', 'ar': 'Arabe'}
COLONNES = ['Espace concerné', 'Page ou fonctionnalité', 'Identifiant technique du texte', 'Texte français de référence',
            'Traduction actuelle', 'Correction proposée', 'Statut de validation']
STATUTS = ['À relire', 'Validé', 'À corriger', 'Non traduit', 'Référence']
GROUPES = {  # groupe de l'export → (espace, page ou fonctionnalité)
    'vitrine:contenus': ('Vitrine', 'Pages de la vitrine'),
    'vitrine:acces': ('Vitrine', 'Fiche de démonstration : accès'),
    'plateforme:ui': ('Parcours client', 'Recherche, fiches, interface commune'),
    'plateforme:booking': ('Parcours client', 'Réservation et suivi'),
    'plateforme:pages': ('Parcours client', 'Pages d’information'),
    'plateforme:phone': ('Parcours client', 'Saisie du téléphone'),
    'plateforme:pagination': ('Parcours client', 'Pagination'),
    'plateforme:partner': ('Espace partenaire', 'Espace partenaire'),
    'plateforme:admin': ('Espace administrateur', 'Espace administrateur'),
    'plateforme:support': ('Espaces partenaire et administrateur', 'Assistance'),
    'plateforme:emails': ('E-mails et notifications', 'E-mails'),
    'plateforme:json': ('E-mails et notifications', 'E-mails de compte (confirmation d’adresse, mot de passe)'),
    'plateforme:validation': ('Messages d’erreur', 'Contrôle des formulaires'),
    'plateforme:auth': ('Messages d’erreur', 'Connexion'),
    'plateforme:passwords': ('Messages d’erreur', 'Mot de passe'),
    'plateforme:security': ('Messages d’erreur', 'Sécurité du compte'),
    'plateforme:billing': ('Documents', 'Facturation : écrans et documents PDF'),
    'plateforme:page-faq': ('Documents', 'Questions fréquentes'),
    'plateforme:page-terms': ('Documents', 'Conditions d’utilisation'),
    'plateforme:page-legal': ('Documents', 'Mentions légales'),
    'plateforme:page-privacy': ('Documents', 'Politique de confidentialité'),
}
TECHNIQUES = {'code', 'dir', 'prefixe'}  # réglages, pas des textes à traduire


def lignes(donnees, langue):
    for groupe, (espace, page) in GROUPES.items():
        for ident, textes in donnees.get(groupe, {}).items():
            if groupe == 'vitrine:contenus' and (ident in TECHNIQUES or ident.startswith('slugs.')):
                continue
            if ident.startswith('validation.custom.'):
                continue  # exemple livré avec Laravel, jamais affiché
            segments = ident.split('.')
            detail = segments[1] if groupe.startswith('plateforme:') and not groupe.startswith('plateforme:page') and groupe != 'plateforme:json' and len(segments) > 2 else (segments[0] if groupe == 'vitrine:contenus' and len(segments) > 1 else '')
            reference = textes.get('fr') or ''
            actuelle = textes.get(langue) or ''
            if langue == 'fr':
                statut = 'Référence' if reference else 'Non traduit'
            else:
                statut = 'À relire' if actuelle else 'Non traduit'
            if not reference:
                reference = '(pas de texte français : le texte anglais s’affiche) ' + (textes.get('en') or '')
            yield [espace, page + (' › ' + detail if detail else ''), ident, reference, actuelle, '', statut]


def classeur(donnees, langue, chemin):
    wb = Workbook()
    ws = wb.active
    ws.title = 'Textes'
    ws.append(COLONNES)
    total = 0
    for ligne in lignes(donnees, langue):
        ws.append(ligne)
        total += 1
    for cellule in ws[1]:
        cellule.font = Font(bold=True, color='FFFFFF')
        cellule.fill = PatternFill('solid', fgColor='1F3D36')
        cellule.alignment = Alignment(vertical='center', wrap_text=True)
    for lettre, largeur in zip('ABCDEFG', (24, 34, 38, 60, 60, 60, 18)):
        ws.column_dimensions[lettre].width = largeur
    rtl = langue == 'ar'
    for rangee in ws.iter_rows(min_row=2):
        for c in rangee:
            c.alignment = Alignment(wrap_text=True, vertical='top', horizontal='right' if rtl and c.column in (5, 6) else None,
                                    readingOrder=2 if rtl and c.column in (5, 6) else 0)
        rangee[2].font = Font(name='Consolas', size=9, color='555555')
    ws.freeze_panes = 'A2'
    ws.auto_filter.ref = ws.dimensions
    dv = DataValidation(type='list', formula1='"' + ','.join(STATUTS) + '"', allow_blank=True)
    ws.add_data_validation(dv)
    dv.add(f'G2:G{total + 1}')

    aide = wb.create_sheet('Lisez-moi')
    for texte in [
        f'HammamLuxury — relecture des textes : {LANGUES[langue]}',
        '',
        f'{total} textes. Une ligne par texte affiché : vitrine, parcours client, espaces partenaire et administrateur, e-mails, messages d’erreur, documents.',
        'Colonne « Correction proposée » : écrivez le texte corrigé en entier. Laissez vide si la traduction actuelle convient.',
        'Colonne « Statut de validation » : À relire, Validé, À corriger, Non traduit. « Référence » désigne le texte français d’origine.',
        'Ne modifiez pas la colonne « Identifiant technique du texte » : elle sert à reporter vos corrections.',
        'À conserver tels quels dans la traduction : les mots précédés de deux-points (:name, :count, :date…), les balises entre chevrons (<strong>, <a>…) et les barres verticales « | » qui séparent le singulier du pluriel.',
        'Les lignes « Non traduit » n’ont pas encore de texte dans cette langue.',
        'Ce fichier s’ouvre avec Excel, LibreOffice ou Google Sheets ; il ne dépend d’aucun autre outil.',
    ]:
        aide.append([texte])
    aide.column_dimensions['A'].width = 140
    aide['A1'].font = Font(bold=True, size=14)
    for c in aide['A']:
        c.alignment = Alignment(wrap_text=True, vertical='top')
    wb.save(chemin)
    return total


if __name__ == '__main__':
    donnees = json.load(open(sys.argv[1], encoding='utf-8'))
    inconnus = set(donnees) - set(GROUPES)
    assert not inconnus, f'Groupes sans rubrique : {inconnus}'
    for code in sys.argv[3:] or ['fr', 'en', 'es']:
        nom = LANGUES[code]
        chemin = f'{sys.argv[2]}/hammamluxury-textes-{code}-{nom.lower()}.xlsx'
        print(chemin, classeur(donnees, code, chemin))
