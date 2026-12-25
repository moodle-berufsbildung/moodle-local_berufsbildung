@local @local_berufsbildung
Feature: Dossier einer lernenden Person
  Als lernende oder zustaendige Person
  will ich alle fertigen Dokumente an einem Ort finden
  damit ich sie vor der Loeschung sichern kann

  Background:
    Given the following "users" exist:
      | username | firstname | lastname  |
      | bea      | Bea       | Bildnerin |
    And the following "local_berufsbildung > learners" exist:
      | username | firstname | lastname | beruf  | jahrgang        |
      | lea      | Lea       | Lernende | AU_EFZ | ##-1 year##%Y## |
      | tom      | Tom       | Tester   | AU_EFZ | 2010            |
    And the following "local_berufsbildung > assignments" exist:
      | trainer | learner |
      | bea     | lea     |

  Scenario: Die lernende Person oeffnet ihr Dossier von Meine Lehre
    Given I log in as "lea"
    And I follow "My apprenticeship"
    When I click on "Dossier" "link" in the "region-main" "region"
    Then I should see "My dossier"
    And I should see "There are no completed documents yet."
    And I should not see "Download everything as ZIP"
    And I should not see "will be deleted"

  Scenario: Die zustaendige Person oeffnet das Dossier von Meine Lernenden
    Given I log in as "bea"
    And I follow "My trainees"
    When I click on "Dossier" "link" in the "region-main" "region"
    Then I should see "Dossier of Lea Lernende"

  Scenario: Nach der Lehre steht das Loeschdatum da
    Given I log in as "tom"
    And I follow "My apprenticeship"
    When I click on "Dossier" "link" in the "region-main" "region"
    Then I should see "The deletion is imminent"
