/**
 * Mega Filter Pack
 * 
 * @license Commercial
 * @author info@ocdemo.eu
 * 
 * All code within this file is copyright OC Mega Extensions.
 * You may not copy or reuse code within this file without written permission. 
 */

Vue.component('ocme-autocomplete', {
	template: 
		'<div' +
			' :id="`ocme-autocomplete-${id}`"' +
			' role="combobox"' +
			' aria-haspopup="listbox"' +
			' :aria-owns="`result-list-${id}`"' +
			' :aria-expanded="(isFocused && data.length > 0) ? \'true\' : \'false\'"' +
			' :class="{ \'ocme-autcomplete\': true, \'ocme-autcomplete-loading\': isBusy }"' +
		'>' +
			'<div :class="inputGroupClasses">' +
				'<div ref="prependDiv" v-if="$slots.prepend || prepend" class="input-group-prepend">' +
					'<slot name="prepend">' +
						'<span class="input-group-text">{{ prepend }}</span>' +
					'</slot>' +
				'</div>' +
				'<div class="ocme-autocomplete-input">' +
					'<div class="ocme-autcomplete-spinner"></div>' +
					'<input' +
						' ref="input"' +
						' :id="`ocme-autocomplete-input-${id}`"' +
						' type="text"' +
						' role="searchbox"' +
						' :class="`form-control ${inputClass}`"' +
						' :aria-labelledby="ariaLabelledBy"' +
						' aria-multiline="false"' +
						' aria-autocomplete="list"' +
						' :aria-controls="`result-list-${id}`"' +
						' :aria-activedescendant="`selected-option-${id}`"' +
						' :name="inputName"' +
						' :placeholder="placeholder"' +
						' :aria-label="(!ariaLabelledBy) ? placeholder : false"' +
						' :value="inputValue"' +
						' :disabled="disabled"' +
						' @focus="isFocused = true"' +
						' @blur="handleFocusOut"' +
						' @input="handleInput($event.target.value)"' +
						' @keydown.esc="handleEsc($event.target.value)"' +
						' @keydown.enter="handleEnter"' +
						' @keyup="$emit(\'keyup\', $event)"' +
					' />' +
				'</div>' +
				'<div v-if="$slots.append || append" :class="`${slotAppendClass}`">' +
					'<slot name="append">' +
						'<span class="input-group-text">{{ append }}</span>' +
					'</slot>' +
				'</div>' +
			'</div>' +
			'<ocme-autocomplete-list' +
				' :id="`result-list-${id}`"' +
				' class="ocme-autcomplete-list"' +
				' ref="list"' +
				' v-show="isOpened"' +
				' :query="inputValue"' +
				' :data="formattedData"' +
				' :background-variant="backgroundVariant"' +
				' :background-variant-resolver="backgroundVariantResolver"' +
				' :text-variant="textVariant"' +
				' :maxMatches="maxMatches"' +
				' :minMatchingChars="minMatchingChars"' +
				' :disableSort="disableSort"' +
				' :showOnFocus="showOnFocus"' +
				' :showAllResults="showAllResults"' +
				' @hit="handleHit"' +
				' @listItemBlur="handleChildBlur"' +
				' :highlightClass=\'highlightClass\'' +
				' :disabledValues="disabledValues"' +
				' :vbtUniqueId="id"' +
				' role="listbox"' +
			'>' +
				'<template v-for="(slot, slotName) in $scopedSlots" :slot="slotName" slot-scope="{ data, htmlText }">' +
					'<slot :name="slotName" v-bind="{ data, htmlText }"></slot>' +
				'</template>' +
			'</ocme-autocomplete-list>' +
		'</div>',
	
	props: {
		ariaLabelledBy: {
			type: String,
			default: null
		},
		size: {
			type: String,
			default: null,
			validator: size => ['lg', 'md', 'sm'].indexOf(size) > -1
		},
		value: {
			type: String
		},
		disabled: {
			type: Boolean,
			default: false
		},
		data: {
			type: Array,
			required: true,
			validator: d => d instanceof Array
		},
		serializer: {
			type: Function,
			default: (d) => d,
			validator: d => d instanceof Function
		},
		displaySerializer: {
			type: Function,
			validator: d => d instanceof Function
		},
		screenReaderTextSerializer: {
			type: Function,
			validator: d => d instanceof Function
		},
		backgroundVariant: String,
		backgroundVariantResolver: {
			type: Function,
			default: (d) => d,
			validator: d => d instanceof Function
		},
		disabledValues: {
			type: Array,
			default: () => []
		},
		textVariant: String,
		inputClass: {
			type: String,
			default: ''
		},
		inputGroupClass: {
			type: String,
			default: 'input-group'
		},
		slotAppendClass: {
			type: String,
			default: 'input-group-addon'
		},
		inputName: {
			type: String,
			default: undefined
		},
		maxMatches: {
			type: Number,
			default: 10
		},
		minMatchingChars: {
			type: Number,
			default: 2
		},
		disableSort: {
			type: Boolean,
			default: false
		},
		showOnFocus: {
			type: Boolean,
			default: false
		},
		showAllResults: {
			type: Boolean,
			default: false
		},
		autoClose: {
			type: Boolean,
			default: true
		},
		ieCloseFix: {
			type: Boolean,
			default: true
		},
		placeholder: String,
		prepend: String,
		append: String,
		highlightClass: String
	  },
	computed: {
		id() {
			return Math.floor(Math.random() * 100000);
		},
		inputGroupClasses() {
			var vm = this,
				cls = vm.inputGroupClass;
			
			if( ! ( vm.$slots.prepend || vm.prepend ) && ! ( vm.$slots.prepend || vm.prepend ) ) {
			//	cls = cls.replace('input-group','');
			}
			
			return vm.size ? `${cls} ${cls}-${vm.size}` : cls;
		},
		formattedData() {
		  if (!(this.data instanceof Array)) {
			return [];
		  }
		  return this.data.map((d, i) => {
			return {
			  id: i,
			  data: d,
			  screenReaderText: this._screenReaderTextSerializer(d),
			  displayText: this._displaySerializer(d),
			  text: this.serializer(d)
			}
		  })
		}
	},
	methods: {
		_displaySerializer(d){
		  if ( typeof d === "object" && !Array.isArray(d) && d !== null){
		   if (this.displaySerializer){
			  return this.displaySerializer(d);
			} else {
			  return this.serializer(d);
			}
		  } else {
			return d;
		  }
		},
		_screenReaderTextSerializer(d){
		  if ( typeof d === "object" && !Array.isArray(d) && d !== null){
		   if (this.screenReaderTextSerializer){
			  return this.screenReaderTextSerializer(d);
			} else {
			  return this.serializer(d);
			}
		  } else {
			return d;
		  }
		},
		resizeList(el) {
		  const rect = el.getBoundingClientRect();
		  const listStyle = this.$refs.list.$el.style;
		  // Set the width of the list on resize
		  listStyle.width = rect.width + 'px';
		  // Set the margin when the prepend prop or slot is populated
		  // (setting the "left" CSS property doesn't work)
		  if (this.$refs.prependDiv) {
			const prependRect = this.$refs.prependDiv.getBoundingClientRect();
			listStyle.marginLeft = prependRect.width + 'px';
		  }
		},
		handleHit(evt) {
		  if (typeof this.value !== 'undefined') {
			this.$emit('input', evt.text);
		  }
		  
			this.inputValue = evt.text;
			this.$emit('hit', evt.data);
			
		  if (this.autoClose) {
			this.$refs.input.blur();
			this.isFocused = false;
		  }
		},
		handleChildBlur() {
		  this.$refs.input.focus();
		  this.isFocused = false;
		},
		runFocusOut(tgt) {
		  if (tgt && tgt.classList.contains('ocme-autocomplte-item')) {
			return;
		  }
		  this.isFocused = false;
		},
		handleFocusOut(evt) {
		  const tgt = evt.relatedTarget;
		  if (!!navigator.userAgent.match(/Trident.*rv:11\./) && this.ieCloseFix) {
			setTimeout(() => { this.runFocusOut(tgt) }, 300);
		  } else {
			this.runFocusOut(tgt);
		  }
		},
		handleInput(newValue) {
		  this.isFocused = true;
		  this.inputValue = newValue;
		  // If v-model is being used, emit an input event
		  if (/*newValue !== '' &&*/ typeof this.value !== 'undefined') {
			this.$emit('input', newValue);
		  }
		},
		handleEsc(inputValue) {
			var vm = this;
			
		  if (inputValue === '') {
			this.$refs.input.blur();
			this.isFocused = false;
		  }// else {
			this.inputValue = '';
			this.$emit('input', '');
			this.$emit('hit');
		 // }
		},
		handleIsOpened(v) {
			this.isOpened = v;
		},
		handleEnter() {
			if( this.isBusy ) {
				this.isBusy = false;
			}
		},
		checkIsOpened: function(){
			this.isOpened = ! this.isBusy && this.isFocused && this.data.length > 0;
		}
	},
	data() {
		return {
			isBusy: false,
			isOpened: false,
			isFocused: false,
			inputValue: this.value || ''
		};
	},
	mounted() {
		var vm = this;
		
		vm.$on('isOpened', vm.handleIsOpened);
		
		this.$_ro = new ResizeObserver(e => {
		  this.resizeList(this.$refs.input);
		});
		this.$_ro.observe(this.$refs.input);
		this.$_ro.observe(this.$refs.list.$el);
	},
	beforeDestroy() {
		this.$_ro.disconnect();
	},
	watch: {
		isFocused: function(val){
			this.$emit(val ? 'active' : 'idle');
			this.checkIsOpened();
		},
		isOpened: function(val){
			this.$emit(val ? 'open' : 'close');
		},
		isBusy: function(val){
			this.checkIsOpened();
		},
		value: function(val) {
			this.inputValue = val;
		},
		inputValue: function(val, old){
			if( val !== '' ) {
				this.$emit('before');
				this.isBusy = true;
				this.$emit('change');
			}
		},
		data: function(){
			if( this.isBusy ) {
				this.isBusy = false;
			} else if( ! this.isFocused ) {
				this.isOpened = false;
				//this.checkIsOpened();
			}
		}
	}
});

Vue.component('ocme-autocomplete-list', {
	template: 
		'<div class="list-group shadow" ref="suggestionList">' +
			'<ocme-autocomplete-list-item' +
				' v-for="(item, id) in matchedItems" :key="id"' +
				' :active="isListItemActive(id)"' +
				' :id="(isListItemActive(id)) ? `selected-option-${vbtUniqueId}` : false"' +
				' :data="item.data"' +
				' :html-text="highlight(item.displayText)"' +
				' role="option"' +
				' :aria-selected="(isListItemActive(id)) ? \'true\' : \'false\'"' +
				' :screen-reader-text="(item.screenReaderText) ? item.screenReaderText : item.text"' +
				' :disabled="isDisabledItem(item)"' +
				' :background-variant="backgroundVariant"' +
				' :background-variant-resolver="backgroundVariantResolver"' +
				' :text-variant="textVariant"' +
				' @click.native="handleHit(item, $event)"' +
				' v-on="$listeners"' +
			  '>' +
				'<template v-if="$scopedSlots.suggestion" slot="suggestion" slot-scope="{ data, htmlText }">' +
					'<slot name="suggestion" v-bind="{ data, htmlText }" />' +
				'</template>' +
			'</ocme-autocomplete-list-item>' +
		'</div>',
	props: {
		data: {
		  type: Array,
		  required: true,
		  validator: d => d instanceof Array
		},
		query: {
		  type: String,
		  default: ''
		},
		vbtUniqueId: {
		  type: Number,
		  required: true
		},
		backgroundVariant: {
		  type: String
		},
		backgroundVariantResolver: {
		  type: Function,
		  default: (d) => null,
		  validator: d => d instanceof Function
		},
		disableSort: {
		  type: Boolean
		},
		textVariant: {
		  type: String
		},
		maxMatches: {
		  type: Number,
		  default: 10
		},
		minMatchingChars: {
		  type: Number,
		  default: 2
		},
		disabledValues: {
		  type: Array,
		  default: () => []
		},
		showOnFocus: {
		  type: Boolean,
		  default: false
		},
		showAllResults: {
		  type: Boolean,
		  default: false
		},
		highlightClass: {
		  type: String,
		  default: 'ocme-autocomplte-matched-text'
		}
	},
	created() {
	  this.$parent.$on('input', this.resetActiveListItem);
	  this.$parent.$on('keyup', this.handleParentInputKeyup);
	},
	data() {
	  return {
		activeListItem: -1
	  }
	},
	computed: {
	  highlight() {
		  var vm = this;
		  
		return text => {
		 // text = vm.sanitize(text)
		  if (this.query.length === 0) {
			return text;
		  }
		  
		  const re = new RegExp(this.escapedQuery, 'gi');
		  let after = '';
		  
		  if( text.indexOf('<') > -1 ) {
			  after = text.substr(text.indexOf('<'));
			  text = text.substr(0, text.indexOf('<'));  
		  }
		  
		  text = text.replace(re, `<span class='${this.highlightClass}'>$&</span>`);
		  
		  return text + after;
		};
	  },
	  escapedQuery() {
		return this.escapeRegExp(this.sanitize(this.query))
	  },
	  actionableItems() {
		return _.reject(this.matchedItems, (matchedItem) => {
		  return this.isDisabledItem(matchedItem)
		})
	  },
	  matchedItems() {
		if (!this.showOnFocus && (_.isEmpty(this.query) || this.query.length < this.minMatchingChars)) {
		  return []
		}
		const re = new RegExp(this.showAllResults ? '' : this.escapedQuery, 'gi');
		
		// Filter, sort, and concat
		return this.data
		  .filter(i => i.text.match(re) !== null)
		  .sort((a, b) => {
			if (this.disableSort) return 0
			const aIndex = a.text.indexOf(a.text.match(re)[0])
			const bIndex = b.text.indexOf(b.text.match(re)[0])
			if (aIndex < bIndex) { return -1 }
			if (aIndex > bIndex) { return 1 }
			return 0
		  }).slice(0, this.maxMatches)
	  }
	},
	methods: {
		sanitize(text) {
  return text.replace(/</g, '&lt;').replace(/>/g, '&gt;')
},
escapeRegExp(str) {
  return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
},
	  handleParentInputKeyup(e) {
		switch (e.keyCode) {
		  case 40: // down arrow
			this.selectNextListItem();
			break
		  case 38: // up arrow
			this.selectPreviousListItem();
			break
		  case 13: // enter
			this.hitActiveListItem();
			break
		}
	  },
	  handleHit(item, evt) {
		this.$emit('hit', item)
		evt.preventDefault()
	  },
	  hitActiveListItem() {
		if (this.activeListItem < 0) {
			this.$parent.$emit('isOpened', false);
		  //this.selectNextListItem();
		}
		if (this.activeListItem >= 0) {
		  this.$emit('hit', this.matchedItems[this.activeListItem])
		}
	  },
	  isDisabledItem(item) {
		return _.includes(this.disabledValues, item.text)
	  },
	  isListItemActive(id) {
		return this.activeListItem === id
	  },
	  resetActiveListItem() {
		this.activeListItem = -1
	  },
	  findIndexForNextActiveItem(itemsToSearch, currentSelectedItem) {
		if (!itemsToSearch) {
		  itemsToSearch = this.matchedItems
		}
		if (currentSelectedItem === undefined) {
		  currentSelectedItem = this.activeListItem
		}
		let nextActiveIndex = _.findIndex(
		  itemsToSearch,
		  function(o) { return !this.isDisabledItem(o) }.bind(this),
		  currentSelectedItem + 1
		)
		if (nextActiveIndex === -1) {
		  nextActiveIndex = _.findIndex(
			itemsToSearch,
			function(o) { return !this.isDisabledItem(o) }.bind(this)
		  )
		}
		return nextActiveIndex
	  },
	  selectNextListItem() {
		if (this.actionableItems.length <= 0) {
		  this.activeListItem = -1;
		  return true;
		}
		this.activeListItem = this.findIndexForNextActiveItem();
	  },
	  selectPreviousListItem() {
		if (this.actionableItems.length <= 0) {
		  this.activeListItem = -1;
		  return true;
		} else if (this.activeListItem === 0) {
		  this.activeListItem = -1;
		}
		let reversedList = _.reverse(_.clone(this.matchedItems));
		let currerntReversedIndex = ((this.matchedItems.length - 1) - this.activeListItem);
		let nextReverseIndex = this.findIndexForNextActiveItem(reversedList, currerntReversedIndex);
		this.activeListItem = (this.matchedItems.length - 1) - nextReverseIndex;
	  }
	},
	watch: {
	  activeListItem(newValue, oldValue) {
		if (!this.$parent.autoClose && this.$parent.isFocused === false) {
		  this.$parent.isFocused = true;
		}
		if (newValue >= 0) {
		  const scrollContainer = this.$refs.suggestionList;
		  const listItem = scrollContainer.children[this.activeListItem];
		  const scrollContainerlHeight = scrollContainer.clientHeight;
		  const listItemHeight = listItem.clientHeight;
		  const visibleItems = Math.floor(
			scrollContainerlHeight / (listItemHeight + 20)
		  )
		  if (newValue >= visibleItems) {
			scrollContainer.scrollTop = listItemHeight * this.activeListItem;
		  } else {
			scrollContainer.scrollTop = 0;
		  }
		  listItem.focus();
		}
	  }
	}
});

Vue.component('ocme-autocomplete-list-item', {
	template: 
		'<a' +
			' @keydown.tab="$emit(\'listItemBlur\')"' +
			' @keydown.esc.stop.prevent="$emit(\'listItemBlur\')"' +
			' @keydown.down.prevent' +
			' @keydown.up.prevent' +
			' @keyup.down="$parent.selectNextListItem($event)"' +
			' @keyup.up="$parent.selectPreviousListItem($event)"' +
			' @blur="processFocusOut"' +
			' tabindex="0"' +
			' href="#"' +
			' :class="textClasses"' +
	  '>' +
		'<div class="sr-only">{{screenReaderText}}</div>' +
		'<div aria-hidden="true">' +
		  '<slot name="suggestion" v-bind="{ data: data, htmlText: htmlText }">' +
			'<span v-html="htmlText"></span>' +
		  '</slot>' +
		'</div>' +
	  '</a>',
  
  props: {
    active: {
      type: Boolean
    },
    data: {},
    screenReaderText: {
      type: String
    },
    htmlText: {
      type: String
    },
    disabled: {
      type: Boolean
    },
    backgroundVariant: {
      type: String
    },
    backgroundVariantResolver: {
      type: Function,
      default: (d) => null,
      validator: d => d instanceof Function
    },
    textVariant: {
      type: String
    }
  },
  data: function() {
    return {
      baseTextClasses: ['ocme-autocomplte-item', 'list-group-item', 'list-group-item-action']
    }
  },
  computed: {
    textClasses() {
      const classes = [...this.baseTextClasses]
      const backgroundVariantResolverResult = this.backgroundVariantResolver(this.data)
      const backgroundVariant =
          (typeof backgroundVariantResolverResult === 'string' && backgroundVariantResolverResult.trim()) ||
          this.backgroundVariant
      if (backgroundVariant) classes.push(`list-group-item-${backgroundVariant}`)
      if (this.textVariant) classes.push(`text-${this.textVariant}`)
      if (this.disabled) classes.push('disabled')
      return classes.join(' ')
    }
  },
  methods: {
    processFocusOut(evt) {
      const tgt = evt.relatedTarget
      if (tgt && tgt.classList.contains('ocme-autocomplte-item')) {
        return
      }
      this.$emit('listItemBlur')
    }
  }
});