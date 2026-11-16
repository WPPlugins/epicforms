import { useEffect, useState } from 'react'
import { registerBlockType } from '@wordpress/blocks'
import { InspectorControls, PanelColorSettings, useBlockProps } from '@wordpress/block-editor'
import { Flex, FlexBlock, BaseControl, PanelBody, SelectControl, __experimentalUnitControl } from '@wordpress/components'

import metadata from './block.json'

import './public.css'
import App from './App'

import ConfigurationLoader from '@epicformbuilder/common/services/ConfigurationLoader'
import { fetchPublishedForms } from '@epicformbuilder/public/services/api'
import PickAForm from './scenes/PickAForm'

import LogoSVG from './images/logo-red.svg?react'

if (!window.__EPICFORMBUILDER__) {
    window.__EPICFORMBUILDER__ = {
        __WP_API__: window?.wpApiSettings
    }
}

const FormSettings = ({ forms, attributes, setAttributes }) => {
  return (
    <PanelBody title="Form Settings">
      <BaseControl>
        <SelectControl
          label="Form"
          value={ attributes.id }
          options={ forms.map( form => ({ value: form.uid, label: form.title }) ) }
          onChange={ form => setAttributes( { 'id': form } ) }
        />
      </BaseControl>
    </PanelBody>
  )
}

const FieldStyles = ({ attributes, setAttributes }) => {
  return (
    <PanelBody title="Field Styles">
      <Flex gap={ 4 } align="flex-start" justify="space-between">
        <FlexBlock>
          <SelectControl
            label="Size"
            value={ attributes.inputSize }
            options={ [
              { label: 'Small', value: 'small', },
              { label: 'Medium', value: 'medium', },
              { label: 'Large', value: 'large', },
            ] }
            onChange={ size => setAttributes( { 'inputSize': size } ) }
          />
        </FlexBlock>
        <FlexBlock>
          <SelectControl
            label="Border Style"
            value={ attributes.inputBorderStyle }
            options={ [
                { label: 'None', value: 'none', },
                { label: 'Solid', value: 'solid', },
                { label: 'Dashed', value: 'dashed', },
                { label: 'Dotted', value: 'dotted', },
            ] }
            onChange={ style => setAttributes( { 'inputBorderStyle': style } ) }
          />
        </FlexBlock>
      </Flex>
      <Flex gap={ 4 } align="flex-start" justify="space-between">
        <FlexBlock>
          <__experimentalUnitControl
            label="Border Size"
            value={ attributes.inputBorderWidth }
            min={ 0 }
            onChange={ width => setAttributes( { 'inputBorderWidth': width } ) }
            isUnitSelectTabbable
          />
        </FlexBlock>
        <FlexBlock>
          <__experimentalUnitControl
            label="Border Radius"
            value={ attributes.inputBorderRadius }
            min={ 0 }
            isUnitSelectTabbable
            onChange={ radius => setAttributes( { 'inputBorderRadius': radius } ) }
          />
        </FlexBlock>
      </Flex>

      <div className="epicforms-gutenberg-editor-panel-color-settings">
        <label>Colors</label>
        <PanelColorSettings
          __experimentalIsRenderedInSidebar
          enableAlpha
          showTitle={ false }
          className="epicforms-gutenberg-editor-panel-color-settings-picker"
          colorSettings={ [
            {
              value: attributes.inputBackgroundColor,
              onChange: color => setAttributes( { 'inputBackgroundColor': color } ),
              label: 'Background',
            },
            {
              value: attributes.inputBorderColor,
              onChange: color => setAttributes( { 'inputBorderColor': color } ),
              label: 'Border',
            },
            {
              value: attributes.inputTextColor,
              onChange: color => setAttributes( { 'inputTextColor': color } ),
              label: 'Text',
            },
            {
              value: attributes.inputPlaceholderColor,
              onChange: color => setAttributes( { 'inputPlaceholderColor': color } ),
              label: 'Placeholder',
            },
          ] }
        />
      </div>
    </PanelBody>
  )
}

const LabelStyles = ({ attributes, setAttributes }) => {
  return (
    <PanelBody title="Label Styles">
      <BaseControl>
        <SelectControl
          label="Size"
          value={ attributes.labelSize }
          options={ [
            { label: 'Small', value: 'small', },
            { label: 'Medium', value: 'medium', },
            { label: 'Large', value: 'large', },
          ] }
          onChange={ size => setAttributes( { 'labelSize': size } ) }
        />
      </BaseControl>
      <div className="epicforms-gutenberg-editor-panel-color-settings">
        <label>Colors</label>
        <PanelColorSettings
          __experimentalIsRenderedInSidebar
          enableAlpha
          showTitle={ false }
          className="epicforms-gutenberg-editor-panel-color-settings-picker"
          colorSettings={ [
            {
              value: attributes.labelColor,
              onChange: color => setAttributes( { 'labelColor': color } ),
              label: 'Label',
            },
            {
              value: attributes.textColor,
              onChange: color => setAttributes( { 'textColor': color } ),
              label: 'Text',
            },
            {
              value: attributes.hintColor,
              onChange: color => setAttributes( { 'hintColor': color } ),
              label: 'Hint',
            },
            {
              value: attributes.errorColor,
              onChange: color => setAttributes( { 'errorColor': color } ),
              label: 'Error',
            },
          ] }
        />
      </div>
    </PanelBody>
  )
}

const ButtonStyles = ({ attributes, setAttributes }) => {
  return (
    <PanelBody title="Button Styles">
      <Flex gap={ 4 } align="flex-start" justify="space-between">
        <FlexBlock>
          <SelectControl
            label="Size"
            value={ attributes.buttonSize }
            options={ [
              { label: 'Small', value: 'small', },
              { label: 'Medium', value: 'medium', },
              { label: 'Large', value: 'large', },
            ] }
            onChange={ size => setAttributes( { 'buttonSize': size } ) }
          />
        </FlexBlock>
        <FlexBlock>
          <SelectControl
            label="Border Style"
            value={ attributes.buttonBorderStyle }
            options={ [
              { label: 'None', value: 'none', },
              { label: 'Solid', value: 'solid', },
              { label: 'Dashed', value: 'dashed', },
              { label: 'Dotted', value: 'dotted', },
            ] }
            onChange={ style => setAttributes( { 'buttonBorderStyle': style } ) }
          />
        </FlexBlock>
      </Flex>
      <Flex gap={ 4 } align="flex-start" justify="space-between">
        <FlexBlock>
          <__experimentalUnitControl
            label="Border Size"
            value={ attributes.buttonBorderWidth }
            min={ 0 }
            onChange={ width => setAttributes( { 'buttonBorderWidth': width } ) }
            isUnitSelectTabbable
          />
        </FlexBlock>
        <FlexBlock>
          <__experimentalUnitControl
            label="Border Radius"
            value={ attributes.buttonBorderRadius }
            min={ 0 }
            isUnitSelectTabbable
            onChange={ radius => setAttributes( { 'buttonBorderRadius': radius } ) }
          />
        </FlexBlock>
      </Flex>

      <div className="epicforms-gutenberg-editor-panel-color-settings">
        <label>Colors</label>
        <PanelColorSettings
          __experimentalIsRenderedInSidebar
          enableAlpha
          showTitle={ false }
          className="epicforms-gutenberg-editor-panel-color-settings-picker"
          colorSettings={ [
            {
              value: attributes.buttonBackgroundColor,
              onChange: color => setAttributes( { 'buttonBackgroundColor': color } ),
              label: 'Background',
            },
            {
              value: attributes.buttonBorderColor,
              onChange: color => setAttributes( { 'buttonBorderColor': color } ),
              label: 'Border',
            },
            {
              value: attributes.buttonTextColor,
              onChange: color => setAttributes( { 'buttonTextColor': color } ),
              label: 'Text',
            },
          ] }
        />
      </div>
    </PanelBody>
  )
}

const BlockStyles = ({ attributes, setAttributes }) => {
  return (
    <PanelBody title="Block Styles">
      <Flex gap={ 4 } align="flex-start" justify="space-between">
        <FlexBlock>
          <__experimentalUnitControl
            label="Padding"
            value={ attributes.blockPadding }
            min={ 0 }
            onChange={ padding => setAttributes( { 'blockPadding': padding } ) }
            isUnitSelectTabbable
          />
        </FlexBlock>
        <FlexBlock>
          <SelectControl
            label="Border Style"
            value={ attributes.blockBorderStyle }
            options={ [
              { label: 'None', value: 'none', },
              { label: 'Solid', value: 'solid', },
              { label: 'Dashed', value: 'dashed', },
              { label: 'Dotted', value: 'dotted', },
            ] }
            onChange={ style => setAttributes( { 'blockBorderStyle': style } ) }
          />
        </FlexBlock>
      </Flex>
      <Flex gap={ 4 } align="flex-start" justify="space-between">
        <FlexBlock>
          <__experimentalUnitControl
            label="Border Size"
            value={ attributes.blockBorderWidth }
            min={ 0 }
            onChange={ width => setAttributes( { 'blockBorderWidth': width } ) }
            isUnitSelectTabbable
          />
        </FlexBlock>
        <FlexBlock>
          <__experimentalUnitControl
            label="Border Radius"
            value={ attributes.blockBorderRadius }
            min={ 0 }
            isUnitSelectTabbable
            onChange={ radius => setAttributes( { 'blockBorderRadius': radius } ) }
          />
        </FlexBlock>
      </Flex>

      <BaseControl>
        <SelectControl
          label="Shadow"
          className="epicforms-gutenberg-editor-spacer"
          value={ attributes.blockShadow }
          options={ [
            { label: 'None', value: 'none', },
            { label: 'Small', value: 'small', },
            { label: 'Medium', value: 'medium', },
            { label: 'Large', value: 'large', },
          ] }
          onChange={ shadow => setAttributes( { 'blockShadow': shadow } ) }
        />
      </BaseControl>

      <div className="epicforms-gutenberg-editor-panel-color-settings">
        <label>Colors</label>
        <PanelColorSettings
          __experimentalIsRenderedInSidebar
          enableAlpha
          showTitle={ false }
          className="epicforms-gutenberg-editor-panel-color-settings-picker"
          colorSettings={ [
            {
              value: attributes.blockBackgroundColor,
              onChange: color => setAttributes( { 'blockBackgroundColor': color } ),
              label: 'Background',
            },
            {
              value: attributes.blockBorderColor,
              onChange: color => setAttributes( { 'blockBorderColor': color } ),
              label: 'Border',
            },
          ] }
        />
      </div>
    </PanelBody>
  )
}

const Edit = ({ attributes, setAttributes }) => {
    console.log(attributes)
    const blockProps = useBlockProps({ className: 'epicforms', style: { position: 'relative' } })
    const [ options, setOptions ] = useState( [] )
    const [ error, setError ] = useState( null )

    useEffect(() => {
        ConfigurationLoader.load( "public" )
          .then( fetchPublishedForms )
          .then( options => {
            setOptions( options )
          })
          .catch( e => setError( e?.message || 'The list of forms could not be loaded.' ) )
      }, [])

    if ( attributes.id ) {
        return (
          <>
            <InspectorControls>
              <FormSettings forms={ options } attributes={ attributes } setAttributes={ setAttributes } />
              <FieldStyles attributes={ attributes } setAttributes={ setAttributes } />
              <LabelStyles attributes={ attributes } setAttributes={ setAttributes } />
              <ButtonStyles attributes={ attributes } setAttributes={ setAttributes } />
              <BlockStyles attributes={ attributes } setAttributes={ setAttributes } />
            </InspectorControls>

            <style dangerouslySetInnerHTML={{ __html: `
              #${ blockProps.id }.epicforms {
                --font-size: var(--font-size-${ attributes.inputSize });
                --hint-size: var(--hint-size-${ attributes.labelSize });
                --subtitle-size: var(--subtitle-size-${ attributes.labelSize });
                --title-size: var(--title-size-${ attributes.labelSize });

                --input-border-style: ${ attributes.inputBorderStyle };
                --input-border-width: ${ attributes.inputBorderWidth };
                --input-border-radius: ${ attributes.inputBorderRadius };

                --input-background-color: ${ attributes.inputBackgroundColor };
                --input-border-color: ${ attributes.inputBorderColor };
                --input-text-color: ${ attributes.inputTextColor };
                --input-placeholder-color: ${ attributes.inputPlaceholderColor };

                --label-size: var(--label-size-${ attributes.labelSize });
                --label-text-color: ${ attributes.labelColor };
                --text-color: ${ attributes.textColor };
                --hint-text-color: ${ attributes.hintColor };
                --error-text-color: ${ attributes.errorColor };

                --button-size: var(--button-size-${ attributes.buttonSize });
                --button-border-style: ${ attributes.buttonBorderStyle };
                --button-border-width: ${ attributes.buttonBorderWidth };
                --button-border-radius: ${ attributes.buttonBorderRadius };

                --button-background-color: ${ attributes.buttonBackgroundColor };
                --button-border-color: ${ attributes.buttonBorderColor };
                --button-text-color: ${ attributes.buttonTextColor };

                --block-padding: ${ attributes.blockPadding };
                --block-border-style: ${ attributes.blockBorderStyle };
                --block-border-width: ${ attributes.blockBorderWidth };
                --block-border-radius: ${ attributes.blockBorderRadius };
                --block-shadow: var(--block-shadow-${ attributes.blockShadow });
                --block-background-color: ${ attributes.blockBackgroundColor };
                --block-border-color: ${ attributes.blockBorderColor };
                --block-shadow-color: #000000;
              }
            `}}/>

            <div { ...blockProps }>
              <App id={ attributes.id } preview/>

              {/* Overlay */}
              <div className="epicforms-gutenberg-editor-overlay" />
            </div>
          </>
        )
    }

    return (
      <div { ...blockProps }>
        <PickAForm
          options={ options.map( form => ({ value: form.uid, label: form.title }) ) }
          error={ error }
          onChange={ ( form_id ) => {
              setAttributes( { ...attributes, id: form_id } )
          }}
        />
      </div>
    )
}

// Keywords come from the server-registered definition, where add-ons extend
// them through the `epicforms_search_keywords` filter; the bundled block.json
// copy would otherwise override that filtered list.
const { keywords, ...clientMetadata } = metadata

registerBlockType(
  metadata.name,
  {
    ...clientMetadata,
    icon: LogoSVG,
    edit: Edit,
  }
)
