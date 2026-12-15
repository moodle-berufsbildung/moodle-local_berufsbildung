@local @local_berufsbildung
Feature: Zuordnung anlegen und beenden
  Als Administrator/in
  will ich eine Zuordnung zwischen Berufsbildner/in und Lernender anlegen und wieder beenden koennen
  damit die Zustaendigkeit jederzeit nachvollziehbar bleibt

  Background:
    Given the following "users" exist:
      | username | firstname | lastname      |
      | test_bb  | Beat      | Berufsbildner |
      | test_ler | Anna      | Muster        |

  @javascript
  Scenario: Eine neue Zuordnung anlegen und in der Uebersicht sehen
    Given I log in as "admin"
    And I visit "/local/berufsbildung/zuordnung.php"
    And I click on "New assignment" "link"
    And I click on "Trainer" "field"
    And I type "Beat"
    And I click on "Beat Berufsbildner" item in the autocomplete list
    And I press the escape key
    And I click on "Trainees" "field"
    And I type "Anna"
    And I click on "Anna Muster" item in the autocomplete list
    And I press the escape key
    When I click on "Create assignment" "button"
    Then I should see "1 assignment(s) created."
    And I should see "Active · 1"
    And "Anna Muster" "table_row" should exist
    And I should see "Beat Berufsbildner" in the "Anna Muster" "table_row"

  @javascript
  Scenario: Eine laufende Zuordnung beenden
    Given I log in as "admin"
    And I visit "/local/berufsbildung/zuordnung.php"
    And I click on "New assignment" "link"
    And I click on "Trainer" "field"
    And I type "Beat"
    And I click on "Beat Berufsbildner" item in the autocomplete list
    And I press the escape key
    And I click on "Trainees" "field"
    And I type "Anna"
    And I click on "Anna Muster" item in the autocomplete list
    And I press the escape key
    And I click on "Create assignment" "button"
    When I click on "Actions for Anna Muster" "link"
    And I click on "End assignment with Beat Berufsbildner" "link"
    And I set the field "gueltig_bis[enabled]" to "1"
    And I click on "id_submitbutton" "button"
    Then I should see "Assignment ended."
    And I should see "until" in the "Anna Muster" "table_row"
    And I should see "Primary responsibility ends without a successor"

  Scenario: Die Uebersicht nennt Lernende ohne Hauptverantwortung und trennt nach Status
    Given the following "users" exist:
      | username | firstname | lastname |
      | test_stv | Sara      | Stell    |
      | test_alt | Otto      | Alt      |
    And the following "local_berufsbildung > assignments" exist:
      | trainer  | learner  | rolle           |
      | test_stv | test_ler | stellvertretung |
    And the following "local_berufsbildung > assignments" exist:
      | trainer | learner  | gueltig_von  | gueltig_bis |
      | test_bb | test_alt | ##-2 years## | ##-1 year## |
    And I log in as "admin"
    When I visit "/local/berufsbildung/zuordnung.php"
    Then I should see "To clarify · 1"
    And I should see "Without a primary trainer: Anna Muster."
    And I should see "missing" in the "Anna Muster" "table_row"
    And I should not see "Otto Alt"
    And I click on "Ended · 1" "link"
    And I should see "Beat Berufsbildner" in the "Otto Alt" "table_row"
    And I should not see "Anna Muster" in the "region-main" "region"
