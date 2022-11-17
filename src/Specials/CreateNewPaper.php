<?php

namespace DIQA\ChemExtension\Specials;

use DIQA\ChemExtension\ParserFunctions\RenderLiterature;
use DIQA\ChemExtension\Utils\ArrayTools;
use Exception;
use MediaWiki\Widget\TitlesMultiselectWidget;
use OOUI\ButtonInputWidget;
use OOUI\FieldLayout;
use OOUI\FormLayout;
use OOUI\HtmlSnippet;
use OOUI\Tag;
use OOUI\TextInputWidget;
use OutputPage;
use Philo\Blade\Blade;
use SpecialPage;
use Title;

class CreateNewPaper extends PageCreationSpecial
{

    private $blade;

    function __construct()
    {
        parent::__construct('CreateNewPaper');

        $views = __DIR__ . '/../../views';
        $cache = __DIR__ . '/../../cache';
        if (!is_writable($cache)) {
            throw new Exception("cache folder for blade engine is not writeable: $cache");
        }
        $this->blade = new Blade ($views, $cache);

    }

    /**
     * @throws \OOUI\Exception
     */
    function execute($par)
    {
        try {

            $output = $this->getOutput();
            $this->setHeaders();

            global $wgRequest;
            $doi = $wgRequest->getText('doi', '');
            $paperTitle = $wgRequest->getText('paper-title', '');
            if ($doi != '') {
                try {
                    $data = RenderLiterature::resolveDOI($doi);
                    $paperTitleObj = Title::newFromText(ArrayTools::getFirstIfArray($data->title));
                    $topicSuper = $wgRequest->getText('topic-super', '');
                    $this->createPageAndRedirect($paperTitleObj, $topicSuper);
                } catch (Exception $e) {
                    $this->getOutput()->addHTML($e->getMessage());
                    return;
                }
            } else if ($paperTitle != '') {
                $paperTitleObj =  Title::newFromText($paperTitle);
                $topicSuper = $wgRequest->getText('topic-super', '');
                $this->createPageAndRedirect($paperTitleObj, $topicSuper);
                return;
            }

            OutputPage::setupOOUI();

            $form = $this->createGUI();
            $output->addHTML($form);

        } catch (\Exception $e) {
            $output->addHTML($e->getMessage());
        }
    }

    /**
     * @param string $wgScriptPath
     * @return FormLayout
     * @throws \OOUI\Exception
     */
    private function createGUI(): FormLayout
    {
        global $wgScriptPath;

        $createPaperButton = new ButtonInputWidget([
            'classes' => ['chemext-button'],
            'id' => 'chemext-create-paper',
            'type' => 'submit',
            'label' => $this->msg('chemext-create-paper')->text(),
            'flags' => ['primary', 'progressive'],
            'infusable' => true
        ]);

        $paperTitle = new FieldLayout(
            new TextInputWidget([
                'id' => 'chemext-topic-title',
                'infusable' => true,
                'name' => 'paper-title',
                'placeholder' => $this->msg('paper-hint')
            ]),
            [
                'align' => 'top',
                'label' => $this->msg('paper-label')->text()
            ]
        );

        $topicCategory = new FieldLayout(
            new TitlesMultiselectWidget(['id' =>
                'chemext-topic-super',
                'infusable' => true,
                'name' => 'topic-super',
                'placeholder' => $this->msg('topic-super-hint')->plain(),
                'classes' => ['chemtext-topic-input'],
            ]),
            [
                'align' => 'top',
                'label' => $this->msg('topic-super-label')->text()
            ]
        );


        $doiInput = new FieldLayout(
            new TextInputWidget(['id' => 'chemext-doi', 'name' => 'doi', 'placeholder' => $this->msg('doi-hint')]),
            [
                'align' => 'top',
                'label' => $this->msg('doi-label')->text()
            ]
        );

        $helpSection = $this->getHelpSection('Help:Create_new_paper');

        return new FormLayout(['items' => [$paperTitle, $topicCategory, $createPaperButton, $helpSection],
            'method' => 'post',
            'action' => "$wgScriptPath/index.php/Special:" . $this->getName(),
            'enctype' => 'multipart/form-data',
        ]);
    }


}
